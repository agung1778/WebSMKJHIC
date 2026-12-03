<?php
/**
 * ==========================================================================
 * KONFIGURASI AI CHATBOT (STANDALONE)
 * Masukkan Google Gemini API Key Anda di sini.
 * Dapatkan API Key gratis di: https://aistudio.google.com/app/apikey
 * ==========================================================================
 */

return [
    // 1. Google Gemini API Key (Wajib diisi)
    'gemini_api_key' => getenv('GEMINI_API_KEY') ?: (getenv('GOOGLE_API_KEY') ?: ''),

    // 2. Model Gemini (gunakan model yang kompatibel dengan API key)
    'gemini_model' => getenv('GEMINI_MODEL') ?: 'gemini-3.5-flash-lite',

    // 3. Nama Brand / Website
    'bot_name' => 'AI Customer Assistant',
    'brand_name' => 'Website Kami',

    // 4. Pengaturan Respon
    'timeout' => 10,        // Detik
    'temperature' => 0.4,   // 0.0 = sangat kaku/faktual, 1.0 = sangat kreatif
    'max_tokens' => 800,

    // 5. File Konteks Data / Pengetahuan Website
    'knowledge_file' => __DIR__ . '/knowledge.json',

    // 6. CORS (Izinkan akses dari domain website Anda, atau '*' untuk semua domain)
    'allowed_origin' => '*',
];
