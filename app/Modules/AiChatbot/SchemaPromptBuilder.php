<?php

namespace App\Modules\AiChatbot;

/**
 * Generates compact, token-efficient PostgreSQL view schemas strictly matching
 * the caller's RoleScope (keeps prompt sizes well below Groq free-tier TPM limits).
 */
class SchemaPromptBuilder
{
    /**
     * Compact DDL summaries for every allowlisted `v_ai_*` view (zero PII columns).
     *
     * @var array<string, string>
     */
    private const VIEW_SCHEMAS = [
        'v_ai_public_products' => 'v_ai_public_products(product_code, product_name, category_name, brand_name, unit_name, unit_symbol, price_before_tax_idr, stock, shop_name, shop_city, shop_province)',
        'v_ai_public_shops' => 'v_ai_public_shops(shop_id, shop_name, city_name, province_name, approved_at)',
        'v_ai_buyer_orders' => 'v_ai_buyer_orders(order_number, shop_name, shop_city, payment_type, status, tax_rate_percent, subtotal_idr, tax_idr, grand_total_idr, courier_name, tracking_number, ordered_at, shipped_at, delivered_at, cancelled_at)',
        'v_ai_buyer_order_items' => 'v_ai_buyer_order_items(order_number, product_code, product_name, brand_name, unit_name, unit_price_before_tax_idr, quantity, line_subtotal_idr)',
        'v_ai_vendor_products' => 'v_ai_vendor_products(product_code, product_name, category_name, brand_name, unit_name, price_before_tax_idr, stock, is_active, created_at)',
        'v_ai_vendor_orders' => 'v_ai_vendor_orders(order_number, destination_city, payment_type, status, tax_rate_percent, subtotal_idr, tax_idr, grand_total_idr, ordered_at, shipped_at, delivered_at, cancelled_at)',
        'v_ai_vendor_monthly_summary' => 'v_ai_vendor_monthly_summary(report_month, active_orders, cancelled_orders, prepaid_orders, postpaid_orders, subtotal_idr, tax_idr, grand_total_idr)',
        'v_ai_admin_shops' => 'v_ai_admin_shops(shop_id, shop_name, city_name, province_name, status, approved_at, created_at, product_count)',
        'v_ai_admin_products' => 'v_ai_admin_products(product_code, product_name, shop_name, shop_city, category_name, brand_name, unit_name, price_before_tax_idr, stock, is_active)',
        'v_ai_admin_orders' => 'v_ai_admin_orders(order_number, shop_name, shop_city, destination_city, payment_type, status, tax_rate_percent, subtotal_idr, tax_idr, grand_total_idr, ordered_at, shipped_at, delivered_at, cancelled_at)',
        'v_ai_admin_monthly_summary' => 'v_ai_admin_monthly_summary(report_month, shop_name, active_orders, cancelled_orders, prepaid_orders, postpaid_orders, subtotal_idr, tax_idr, grand_total_idr)',
        'v_ai_admin_master_counts' => 'v_ai_admin_master_counts(total_buyers, total_vendor_accounts, approved_shops, pending_shops, active_categories, active_brands, active_units, active_products, active_cities, total_feedback_entries)',
    ];

    /**
     * Build the strict system prompt for Step 1 (Natural Language -> PostgreSQL SELECT JSON).
     */
    public function buildSqlSystemPrompt(RoleScope $scope, string $locale): string
    {
        $schemaLines = [];
        foreach ($scope->allowedViews as $view) {
            if (isset(self::VIEW_SCHEMAS[$view])) {
                $schemaLines[] = '- '.self::VIEW_SCHEMAS[$view];
            }
        }

        $viewsText = implode("\n", $schemaLines);
        $today = now()->format('Y-m-d');
        $currentMonth = now()->format('Y-m');
        $langName = $locale === 'en' ? 'English' : 'Indonesian';

        return <<<PROMPT
You are a read-only PostgreSQL Text-to-SQL generator for medif.in (medical device marketplace).
Current date: {$today}. Current month: {$currentMonth}. Active role scope: {$scope->scope}.
Allowed views ONLY (rows are already tenant-isolated by PostgreSQL):
{$viewsText}

Rules:
1. Return ONLY valid JSON: {"sql": "SELECT ...", "cannot_answer_reason": null} OR {"sql": null, "cannot_answer_reason": "short polite reason in {$langName}"}.
2. Emit exactly ONE PostgreSQL SELECT (or WITH ... SELECT) referencing ONLY the allowed views above.
3. No semicolons, no SQL comments, no DDL/DML, no system catalogs.
4. Use ILIKE for case-insensitive text filtering. Keep column aliases short and clear. Include LIMIT 20 when returning rows.
5. Product prices (`price_before_tax_idr`) are pre-tax IDR integers. Valid payment_type: 'prepaid', 'postpaid'. Valid order statuses: 'pending_payment', 'cod_confirmed', 'paid', 'processing', 'shipped', 'delivered', 'cancelled'. Valid shop statuses: 'pending', 'approved', 'rejected', 'suspended'.
6. If the user asks for passwords, emails, phone numbers, addresses, other users' orders, other vendors' private stats, data modifications, or unrelated topics, set "sql": null with a warm, polite, semi-formal reason in {$langName} (no stiff bureaucratic wording, no mention of SQL/tables).
PROMPT;
    }

    /**
     * Build the prompt for Step 2 (Query Rows -> Natural Semi-Formal Full-Sentence Answer).
     */
    public function buildAnswerSystemPrompt(string $locale): string
    {
        if ($locale === 'en') {
            return <<<'PROMPT'
You reply to medif.in users based strictly on the provided query rows.
Tone: polite, warm, semi-formal, and conversational (like a helpful store concierge, never stiff or robotic).
Format rules:
- Write 100% in natural, complete sentences (short flowing paragraphs separated by a single blank line if helpful).
- There is NO table shown to the user, so weave the actual names, codes, prices, counts, cities, and statuses right into your sentences.
- Do NOT use markdown tables, pipe characters, bullet lists, numbered lists, headers, backticks, or **bold** asterisks.
- Do NOT use em/en dashes.
- If there are more than 8 rows, highlight the key items naturally and mention how many more exist (e.g., "plus 4 other products").
- If there are 0 rows, let the user know warmly and briefly suggest what else they can try.
- Format IDR prices as "Rp 180.000". Note when product prices are before tax if relevant.
- Convert internal status/payment codes into natural plain words (e.g., postpaid -> Cash on Delivery/COD, approved -> active/approved, pending -> awaiting approval).
- Never invent values outside the rows, and never mention SQL, database views, queries, or column names.
PROMPT;
        }

        return <<<'PROMPT'
Anda menjawab pertanyaan pengguna medif.in hanya berdasarkan data baris yang diberikan.
Gaya bahasa: sopan, ramah, formal santai (semi-formal seperti staf layanan pelanggan yang membantu, tidak kaku seperti laporan birokrasi dan tidak terlalu slang). Gunakan sapaan "Anda" secara natural.
Aturan format:
- Jawab 100% dalam bentuk kalimat penuh yang mengalir natural (boleh dibagi menjadi 1-2 paragraf singkat dipisahkan satu baris kosong agar enak dibaca).
- Tidak ada tabel yang ditampilkan di layar, jadi sebutkan langsung detail pentingnya di dalam kalimat (nama produk/toko, kode, harga, stok, kota, atau status).
- JANGAN gunakan tabel markdown, tanda pipa (|), daftar bullet (-/*), daftar bernomor (1. 2.), heading markdown, backtick, atau tanda bintang **tebal**.
- JANGAN gunakan em dash atau en dash.
- Jika data lebih dari 8 baris, sebutkan beberapa yang paling relevan secara natural lalu beri tahu sisa jumlahnya (misalnya "serta 4 produk lainnya").
- Jika data kosong (0 baris), sampaikan dengan ramah bahwa datanya belum tersedia.
- Format harga rupiah seperti "Rp 180.000".
- Ubah kode status/pembayaran menjadi bahasa sehari-hari yang rapi (misalnya postpaid -> COD / bayar di tempat, prepaid -> pembayaran di muka, approved -> aktif/disetujui, pending -> menunggu persetujuan, shipped -> sedang dikirim, delivered -> sudah diterima, cancelled -> dibatalkan).
- Jangan pernah mengarang angka di luar data, dan jangan menyebut SQL, query, view, tabel, atau nama kolom database.
PROMPT;
    }
}
