<?php

namespace App\Modules\AiChatbot\Providers;

use App\Modules\AiChatbot\Contracts\LlmProviderInterface;
use App\Modules\AiChatbot\LlmSqlResult;
use App\Modules\AiChatbot\RoleScope;
use App\Support\Money;
use Illuminate\Support\Str;

/**
 * Deterministic rule-based Text-to-SQL adapter used ONLY when no cloud API keys
 * (GROQ_API_KEY / GEMINI_API_KEY) are configured, enabling full offline LSP demos.
 *
 * Still executes real SQL through SqlSafetyValidator and ReadOnlySqlExecutor (`medifin_ai_ro`).
 */
class LocalFallbackLlmAdapter implements LlmProviderInterface
{
    /**
     * Return the canonical provider identifier (`demo`).
     */
    public function name(): string
    {
        return 'demo';
    }

    /**
     * Return the deterministic local fallback adapter identifier.
     */
    public function model(): string
    {
        return 'deterministic-local-v1';
    }

    /**
     * Always available as offline deterministic fallback.
     */
    public function isConfigured(): bool
    {
        return true;
    }

    /**
     * Match safe natural-language intents to scoped SELECT queries without external API calls.
     */
    public function generateSql(string $question, string $systemPrompt, RoleScope $scope, string $locale): LlmSqlResult
    {
        $q = Str::lower(trim($question));

        // Refuse PII, credentials, or write-intent queries immediately
        if (preg_match('/\b(password|sandi|email|e-mail|no\s?hp|telepon|phone|alamat|address|paypal|token|session|delete|hapus|drop|update|ubah|insert|tambah|truncate|pg_roles|pg_sleep)\b/i', $q) === 1) {
            return new LlmSqlResult(
                sql: null,
                cannotAnswerReason: $locale === 'en'
                    ? 'Sorry, I cannot share personal details, credentials, or make changes to your data.'
                    : 'Maaf, saya tidak bisa menampilkan data pribadi sensitif, kata sandi, atau mengubah data di sistem.',
                provider: $this->name(),
                model: $this->model(),
            );
        }

        $sql = match ($scope->scope) {
            RoleScope::ADMIN => $this->matchAdminSql($q),
            RoleScope::VENDOR => $this->matchVendorSql($q),
            RoleScope::BUYER => $this->matchBuyerSql($q),
            default => $this->matchPublicSql($q),
        };

        if ($sql === null) {
            return new LlmSqlResult(
                sql: null,
                cannotAnswerReason: $locale === 'en'
                    ? 'In local demo mode, I can help with common questions about products, stock, shops, and orders. Try picking one of the suggested questions.'
                    : 'Di mode demo lokal, saya bisa membantu pertanyaan seputar katalog produk, stok, toko, dan pesanan. Silakan coba salah satu contoh pertanyaan yang tersedia.',
                provider: $this->name(),
                model: $this->model(),
            );
        }

        return new LlmSqlResult(
            sql: $sql,
            cannotAnswerReason: null,
            provider: $this->name(),
            model: $this->model(),
        );
    }

    /**
     * Format query rows into natural plain-text sentences matching the active locale.
     */
    public function summarizeAnswer(string $question, array $rows, string $systemPrompt, string $locale): string
    {
        $isEn = $locale === 'en';
        $count = count($rows);

        if ($count === 0) {
            return $isEn
                ? 'I could not find any matching data for that right now. Try adjusting your keyword or asking something slightly broader.'
                : 'Belum ada data yang cocok untuk pertanyaan tersebut saat ini. Anda bisa coba ubah kata kuncinya sedikit.';
        }

        $first = $rows[0];
        $keys = array_keys($first);

        // 1. Admin master summary counts
        if (in_array('total_buyers', $keys, true) && in_array('approved_shops', $keys, true)) {
            $buyers = (int) ($first['total_buyers'] ?? 0);
            $approved = (int) ($first['approved_shops'] ?? 0);
            $pending = (int) ($first['pending_shops'] ?? 0);
            $products = (int) ($first['active_products'] ?? 0);
            $categories = (int) ($first['active_categories'] ?? 0);
            $brands = (int) ($first['active_brands'] ?? 0);
            $units = (int) ($first['active_units'] ?? 0);

            if ($isEn) {
                return "Here is the current platform overview: there are {$buyers} registered buyers, {$approved} active shops, and {$pending} shops awaiting approval. On the catalog side, {$products} active products are listed across {$categories} categories, {$brands} brands, and {$units} units.";
            }

            return "Ringkasan data saat ini: ada {$buyers} pembeli terdaftar, {$approved} toko aktif, dan {$pending} toko yang masih menunggu persetujuan. Untuk katalog, tersedia {$products} produk aktif dari {$categories} kategori, {$brands} merek, dan {$units} satuan.";
        }

        // 2. Product list (public, vendor, or admin)
        if (in_array('product_name', $keys, true)) {
            $shown = array_slice($rows, 0, 6);
            $items = [];
            $hasPrice = false;
            foreach ($shown as $row) {
                $name = (string) ($row['product_name'] ?? '-');
                $code = isset($row['product_code']) ? " ({$row['product_code']})" : '';
                $pricePart = '';
                $meta = [];
                if (isset($row['price_before_tax_idr']) && is_numeric($row['price_before_tax_idr'])) {
                    $hasPrice = true;
                    $pricePart = ($isEn ? ' at ' : ' seharga ').Money::idr((int) $row['price_before_tax_idr']);
                }
                if (isset($row['stock']) && is_numeric($row['stock'])) {
                    $meta[] = ($isEn ? 'stock ' : 'stok ').(int) $row['stock'];
                }
                if (! empty($row['shop_city'])) {
                    $meta[] = (string) $row['shop_city'];
                } elseif (! empty($row['shop_name'])) {
                    $meta[] = (string) $row['shop_name'];
                }
                $metaPart = $meta !== [] ? ' ('.implode(', ', $meta).')' : '';
                $items[] = $name.$code.$pricePart.$metaPart;
            }
            $joined = $this->joinNatural($items, $isEn);
            $extra = $count - count($shown);
            $more = $extra > 0
                ? ($isEn ? ", plus {$extra} more products" : ", serta {$extra} produk lainnya")
                : '';
            $taxNote = $hasPrice
                ? ($isEn ? ' Prices shown are before tax.' : ' Harga tersebut belum termasuk pajak.')
                : '';

            if ($count === 1) {
                return ($isEn
                    ? "I found 1 matching product: {$joined}."
                    : "Ada 1 produk yang sesuai, yaitu {$joined}.").$taxNote;
            }

            return ($isEn
                ? "There are {$count} matching products, including {$joined}{$more}."
                : "Saat ini ada {$count} produk yang sesuai, yaitu {$joined}{$more}.").$taxNote;
        }

        // 3. Shop list (public or admin)
        if (in_array('shop_name', $keys, true) && in_array('city_name', $keys, true)) {
            $qLower = Str::lower($question);
            if (! in_array('status', $keys, true) && (str_contains($qLower, 'berapa') || str_contains($qLower, 'jumlah') || str_contains($qLower, 'how many') || str_contains($qLower, 'each city') || str_contains($qLower, 'setiap kota'))) {
                $byCity = [];
                foreach ($rows as $row) {
                    $city = (string) ($row['city_name'] ?? '-');
                    $byCity[$city] = ($byCity[$city] ?? 0) + 1;
                }
                $cityParts = [];
                foreach ($byCity as $city => $qty) {
                    $cityParts[] = $isEn
                        ? "{$qty} ".($qty === 1 ? 'shop' : 'shops')." in {$city}"
                        : "{$qty} toko di {$city}";
                }
                $cityList = $this->joinNatural($cityParts, $isEn);

                return $isEn
                    ? "Right now there are {$count} active shops in total, with {$cityList}."
                    : "Saat ini ada total {$count} toko aktif, tersebar dengan {$cityList}.";
            }

            $shown = array_slice($rows, 0, 8);
            $items = [];
            foreach ($shown as $row) {
                $shop = (string) ($row['shop_name'] ?? '-');
                $city = (string) ($row['city_name'] ?? '-');
                $extras = [];
                if (! empty($row['status'])) {
                    $extras[] = $this->humanStatus((string) $row['status'], $isEn);
                }
                if (isset($row['product_count']) && is_numeric($row['product_count'])) {
                    $pCount = (int) $row['product_count'];
                    $extras[] = $isEn ? "{$pCount} products" : "{$pCount} produk";
                }
                $detail = $extras !== [] ? ' ('.implode(', ', $extras).')' : '';
                $items[] = $isEn ? "{$shop} in {$city}{$detail}" : "{$shop} di {$city}{$detail}";
            }
            $joined = $this->joinNatural($items, $isEn);
            $extra = $count - count($shown);
            $more = $extra > 0 ? ($isEn ? ", and {$extra} more" : ", serta {$extra} toko lainnya") : '';

            return $isEn
                ? "There are {$count} shops listed: {$joined}{$more}."
                : "Saat ini tercatat {$count} toko, yaitu {$joined}{$more}.";
        }

        // 4. Orders list (buyer, vendor, or admin)
        if (in_array('order_number', $keys, true)) {
            $shown = array_slice($rows, 0, 5);
            $items = [];
            $sumTotal = 0;
            foreach ($rows as $row) {
                if (isset($row['grand_total_idr']) && is_numeric($row['grand_total_idr'])) {
                    $sumTotal += (int) $row['grand_total_idr'];
                }
            }
            foreach ($shown as $row) {
                $num = (string) ($row['order_number'] ?? '-');
                $parts = [];
                if (! empty($row['shop_name'])) {
                    $parts[] = ($isEn ? 'from ' : 'di ').$row['shop_name'];
                } elseif (! empty($row['destination_city'])) {
                    $parts[] = ($isEn ? 'to ' : 'tujuan ').$row['destination_city'];
                }
                if (! empty($row['status'])) {
                    $parts[] = 'status '.$this->humanStatus((string) $row['status'], $isEn);
                }
                if (! empty($row['payment_type']) && ($row['status'] ?? null) !== 'cod_confirmed') {
                    $parts[] = $this->humanPayment((string) $row['payment_type'], $isEn);
                }
                if (isset($row['grand_total_idr']) && is_numeric($row['grand_total_idr'])) {
                    $parts[] = Money::idr((int) $row['grand_total_idr']);
                }
                $items[] = $parts !== [] ? "{$num} (".implode(', ', $parts).')' : $num;
            }
            $joined = $this->joinNatural($items, $isEn);
            $extra = $count - count($shown);
            $more = $extra > 0 ? ($isEn ? ", plus {$extra} earlier orders" : ", serta {$extra} pesanan lainnya") : '';
            $totalNote = $sumTotal > 0
                ? ($isEn ? ' Combined total is '.Money::idr($sumTotal).'.' : ' Total keseluruhannya sebesar '.Money::idr($sumTotal).'.')
                : '';

            if ($count === 1) {
                return $isEn
                    ? "There is 1 recorded order, namely {$joined}."
                    : "Ada 1 pesanan yang tercatat, yaitu {$joined}.";
            }

            return $isEn
                ? "There are {$count} orders found, including {$joined}{$more}.{$totalNote}"
                : "Ada {$count} pesanan yang tercatat, yaitu {$joined}{$more}.{$totalNote}";
        }

        // 5. Monthly sales / revenue summaries
        if (in_array('report_month', $keys, true) && in_array('grand_total_idr', $keys, true)) {
            $shown = array_slice($rows, 0, 6);
            $items = [];
            foreach ($shown as $row) {
                $month = (string) ($row['report_month'] ?? '-');
                $shop = ! empty($row['shop_name']) ? ' '.$row['shop_name'] : '';
                $active = (int) ($row['active_orders'] ?? 0);
                $total = Money::idr((int) ($row['grand_total_idr'] ?? 0));
                $items[] = $isEn
                    ? "{$month}{$shop} with {$active} active orders totaling {$total}"
                    : "bulan {$month}{$shop} dengan {$active} pesanan aktif senilai {$total}";
            }
            $joined = $this->joinNatural($items, $isEn);
            $extra = $count - count($shown);
            $more = $extra > 0 ? ($isEn ? ", plus {$extra} earlier periods" : ", serta {$extra} periode lainnya") : '';

            return $isEn
                ? "Here is the monthly sales recap: {$joined}{$more}."
                : "Berikut ringkasan penjualannya: {$joined}{$more}.";
        }

        // 6. Category or brand aggregates
        if (in_array('category_name', $keys, true) && in_array('total_products', $keys, true)) {
            $items = array_map(function (array $row) use ($isEn): string {
                $cat = (string) ($row['category_name'] ?? '-');
                $qty = (int) ($row['total_products'] ?? 0);
                $min = isset($row['min_price_idr']) && is_numeric($row['min_price_idr'])
                    ? ($isEn ? ' starting from ' : ' mulai ').Money::idr((int) $row['min_price_idr'])
                    : '';

                return $isEn ? "{$cat} ({$qty} products{$min})" : "{$cat} ({$qty} produk{$min})";
            }, array_slice($rows, 0, 8));

            return $isEn
                ? 'Active categories available are '.$this->joinNatural($items, true).'.'
                : 'Kategori yang tersedia saat ini meliputi '.$this->joinNatural($items, false).'.';
        }

        if (in_array('brand_name', $keys, true) && in_array('total_products', $keys, true)) {
            $items = array_map(function (array $row) use ($isEn): string {
                $brand = (string) ($row['brand_name'] ?? '-');
                $qty = (int) ($row['total_products'] ?? 0);

                return $isEn ? "{$brand} ({$qty} products)" : "{$brand} ({$qty} produk)";
            }, array_slice($rows, 0, 8));

            return $isEn
                ? 'Available brands include '.$this->joinNatural($items, true).'.'
                : 'Merek yang tersedia saat ini antara lain '.$this->joinNatural($items, false).'.';
        }

        // 7. Generic natural-sentence fallback for any arbitrary columns
        $shown = array_slice($rows, 0, 6);
        $entries = [];
        foreach ($shown as $row) {
            $parts = [];
            foreach (array_slice($row, 0, 5, true) as $key => $value) {
                $label = $this->humanLabel((string) $key);
                $formatted = $this->formatScalarValue((string) $key, $value, $isEn);
                $parts[] = "{$label} {$formatted}";
            }
            $entries[] = implode(', ', $parts);
        }

        if ($count === 1) {
            return ($isEn ? 'Here is what I found: ' : 'Berikut hasil yang saya temukan: ').$entries[0].'.';
        }

        $extra = $count - count($shown);
        $more = $extra > 0 ? ($isEn ? " Plus {$extra} more matching items." : " Selain itu masih ada {$extra} data lainnya.") : '';

        return ($isEn
            ? "I found {$count} matching items: "
            : "Saya menemukan {$count} data yang sesuai, yaitu ")
            .implode('; ', $entries).'.'.$more;
    }

    /**
     * @param  list<string>  $items
     */
    private function joinNatural(array $items, bool $isEn): string
    {
        $n = count($items);
        if ($n === 0) {
            return '';
        }
        if ($n === 1) {
            return $items[0];
        }
        $conj = $isEn ? ' and ' : ' dan ';
        if ($n === 2) {
            return $items[0].$conj.$items[1];
        }
        $last = array_pop($items);

        return implode(', ', $items).($isEn ? ', and ' : ', dan ').$last;
    }

    private function humanStatus(string $status, bool $isEn): string
    {
        $mapId = [
            'pending' => 'menunggu persetujuan',
            'approved' => 'aktif',
            'rejected' => 'ditolak',
            'suspended' => 'ditangguhkan',
            'pending_payment' => 'menunggu pembayaran',
            'cod_confirmed' => 'COD dikonfirmasi',
            'paid' => 'sudah dibayar',
            'processing' => 'sedang diproses',
            'shipped' => 'sedang dikirim',
            'delivered' => 'sudah diterima',
            'cancelled' => 'dibatalkan',
        ];
        $mapEn = [
            'pending' => 'awaiting approval',
            'approved' => 'active',
            'rejected' => 'rejected',
            'suspended' => 'suspended',
            'pending_payment' => 'pending payment',
            'cod_confirmed' => 'COD confirmed',
            'paid' => 'paid',
            'processing' => 'processing',
            'shipped' => 'shipped',
            'delivered' => 'delivered',
            'cancelled' => 'cancelled',
        ];
        $map = $isEn ? $mapEn : $mapId;

        return $map[$status] ?? str_replace('_', ' ', $status);
    }

    private function humanPayment(string $paymentType, bool $isEn): string
    {
        if ($paymentType === 'postpaid') {
            return $isEn ? 'COD' : 'bayar di tempat (COD)';
        }
        if ($paymentType === 'prepaid') {
            return $isEn ? 'prepaid' : 'pembayaran di muka';
        }

        return str_replace('_', ' ', $paymentType);
    }

    private function humanLabel(string $key): string
    {
        return str_replace(['_idr', '_'], ['', ' '], $key);
    }

    private function formatScalarValue(string $key, mixed $value, bool $isEn): string
    {
        if ($value === null || $value === '') {
            return '-';
        }
        if (is_bool($value)) {
            return $value ? ($isEn ? 'yes' : 'ya') : ($isEn ? 'no' : 'tidak');
        }
        if (str_contains($key, '_idr') && is_numeric($value)) {
            return Money::idr((int) $value);
        }
        if ($key === 'status') {
            return $this->humanStatus((string) $value, $isEn);
        }
        if ($key === 'payment_type') {
            return $this->humanPayment((string) $value, $isEn);
        }

        return (string) $value;
    }

    private function matchAdminSql(string $q): ?string
    {
        if (str_contains($q, 'master') || str_contains($q, 'ringkas') || str_contains($q, 'summary') || str_contains($q, 'count')) {
            return 'SELECT total_buyers, approved_shops, pending_shops, active_categories, active_brands, active_units, active_products FROM v_ai_admin_master_counts LIMIT 1';
        }
        if (str_contains($q, 'omzet') || str_contains($q, 'penjualan') || str_contains($q, 'pendapatan') || str_contains($q, 'revenue') || str_contains($q, 'rekap') || str_contains($q, 'bulan') || str_contains($q, 'monthly')) {
            return 'SELECT report_month, shop_name, active_orders, prepaid_orders, postpaid_orders, subtotal_idr, tax_idr, grand_total_idr FROM v_ai_admin_monthly_summary ORDER BY report_month DESC, grand_total_idr DESC LIMIT 20';
        }
        if (str_contains($q, 'pending') || str_contains($q, 'menunggu')) {
            return "SELECT shop_name, city_name, status, product_count FROM v_ai_admin_shops WHERE status = 'pending' ORDER BY created_at ASC LIMIT 20";
        }
        if (str_contains($q, 'toko') || str_contains($q, 'vendor') || str_contains($q, 'shop')) {
            return 'SELECT shop_name, city_name, status, product_count FROM v_ai_admin_shops ORDER BY status, shop_name LIMIT 20';
        }
        if (str_contains($q, 'stok') || str_contains($q, 'stock')) {
            return 'SELECT product_code, product_name, shop_name, stock, price_before_tax_idr FROM v_ai_admin_products WHERE stock <= 10 ORDER BY stock ASC LIMIT 20';
        }
        if (str_contains($q, 'order') || str_contains($q, 'pesanan') || str_contains($q, 'cod') || str_contains($q, 'prepaid')) {
            return 'SELECT order_number, shop_name, payment_type, status, grand_total_idr FROM v_ai_admin_orders ORDER BY ordered_at DESC LIMIT 15';
        }
        if (str_contains($q, 'berapa') || str_contains($q, 'total')) {
            return 'SELECT total_buyers, approved_shops, pending_shops, active_categories, active_brands, active_units, active_products FROM v_ai_admin_master_counts LIMIT 1';
        }

        return 'SELECT product_code, product_name, shop_name, shop_city, price_before_tax_idr, stock FROM v_ai_admin_products ORDER BY product_name ASC LIMIT 10';
    }

    private function matchVendorSql(string $q): ?string
    {
        if (str_contains($q, 'stok') || str_contains($q, 'stock') || str_contains($q, 'menipis') || str_contains($q, 'low')) {
            return 'SELECT product_code, product_name, stock, price_before_tax_idr FROM v_ai_vendor_products ORDER BY stock ASC LIMIT 15';
        }
        if (str_contains($q, 'omzet') || str_contains($q, 'penjualan') || str_contains($q, 'revenue') || str_contains($q, 'rekap') || str_contains($q, 'bulan')) {
            return 'SELECT report_month, active_orders, cancelled_orders, prepaid_orders, postpaid_orders, subtotal_idr, tax_idr, grand_total_idr FROM v_ai_vendor_monthly_summary ORDER BY report_month DESC LIMIT 12';
        }
        if (str_contains($q, 'order') || str_contains($q, 'pesanan') || str_contains($q, 'kirim') || str_contains($q, 'ship')) {
            return 'SELECT order_number, destination_city, payment_type, status, grand_total_idr FROM v_ai_vendor_orders ORDER BY ordered_at DESC LIMIT 15';
        }

        return 'SELECT product_code, product_name, category_name, brand_name, price_before_tax_idr, stock, is_active FROM v_ai_vendor_products ORDER BY product_name ASC LIMIT 15';
    }

    private function matchBuyerSql(string $q): ?string
    {
        if (str_contains($q, 'pesanan') || str_contains($q, 'order') || str_contains($q, 'status') || str_contains($q, 'belanja saya') || str_contains($q, 'my order') || str_contains($q, 'total belanja')) {
            return 'SELECT order_number, shop_name, payment_type, status, grand_total_idr FROM v_ai_buyer_orders ORDER BY ordered_at DESC LIMIT 10';
        }

        return $this->matchPublicSql($q);
    }

    private function matchPublicSql(string $q): ?string
    {
        if (str_contains($q, 'toko') || str_contains($q, 'vendor') || str_contains($q, 'shop')) {
            return 'SELECT shop_name, city_name, province_name FROM v_ai_public_shops ORDER BY city_name, shop_name LIMIT 20';
        }
        if (str_contains($q, 'surabaya')) {
            return "SELECT product_code, product_name, brand_name, price_before_tax_idr, stock, shop_name FROM v_ai_public_products WHERE shop_city ILIKE '%surabaya%' ORDER BY price_before_tax_idr ASC LIMIT 15";
        }
        if (str_contains($q, 'bandung')) {
            return "SELECT product_code, product_name, brand_name, price_before_tax_idr, stock, shop_name FROM v_ai_public_products WHERE shop_city ILIKE '%bandung%' ORDER BY price_before_tax_idr ASC LIMIT 15";
        }
        if (str_contains($q, 'termometer') || str_contains($q, 'thermometer')) {
            return "SELECT product_code, product_name, price_before_tax_idr, stock, shop_name, shop_city FROM v_ai_public_products WHERE product_name ILIKE '%thermo%' OR product_name ILIKE '%termo%' LIMIT 10";
        }
        if (str_contains($q, 'tensi') || str_contains($q, 'darah')) {
            return "SELECT product_code, product_name, price_before_tax_idr, stock, shop_name, shop_city FROM v_ai_public_products WHERE product_name ILIKE '%tensi%' OR product_name ILIKE '%gluko%' LIMIT 10";
        }
        if (str_contains($q, 'kursi roda') || str_contains($q, 'wheelchair') || str_contains($q, 'mobilitas')) {
            return "SELECT product_code, product_name, price_before_tax_idr, stock, shop_name, shop_city FROM v_ai_public_products WHERE category_name ILIKE '%mobilitas%' OR product_name ILIKE '%kursi%' LIMIT 10";
        }
        if (str_contains($q, 'termurah') || str_contains($q, 'murah') || str_contains($q, 'cheapest') || str_contains($q, 'lowest')) {
            return 'SELECT product_code, product_name, brand_name, price_before_tax_idr, stock, shop_city FROM v_ai_public_products ORDER BY price_before_tax_idr ASC LIMIT 5';
        }
        if (str_contains($q, 'termahal') || str_contains($q, 'mahal') || str_contains($q, 'expensive') || str_contains($q, 'highest')) {
            return 'SELECT product_code, product_name, brand_name, price_before_tax_idr, stock, shop_city FROM v_ai_public_products ORDER BY price_before_tax_idr DESC LIMIT 5';
        }
        if (str_contains($q, 'kategori') || str_contains($q, 'category')) {
            return 'SELECT category_name, COUNT(*) AS total_products, MIN(price_before_tax_idr) AS min_price_idr FROM v_ai_public_products GROUP BY category_name ORDER BY category_name LIMIT 15';
        }
        if (str_contains($q, 'merek') || str_contains($q, 'brand')) {
            return 'SELECT brand_name, COUNT(*) AS total_products FROM v_ai_public_products GROUP BY brand_name ORDER BY total_products DESC, brand_name LIMIT 15';
        }
        if (str_contains($q, 'produk') || str_contains($q, 'alat') || str_contains($q, 'product') || str_contains($q, 'katalog') || str_contains($q, 'catalog') || str_contains($q, 'stok') || str_contains($q, 'stock')) {
            return 'SELECT product_code, product_name, brand_name, price_before_tax_idr, stock, shop_city FROM v_ai_public_products ORDER BY product_name ASC LIMIT 10';
        }

        return null;
    }
}
