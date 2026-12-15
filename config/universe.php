<?php

/*
 * LQ45 membership (a Screener filter and a badge; it does not define the Universe).
 * The Universe itself comes from universe:sync (fzn0x/idx universe.csv) plus Admin-added tickers.
 * REVISE THE LQ45 LIST BY HAND AFTER EACH REVIEW (IDX publishes the new list in Jan/Aug).
 * Tickers are IDX codes without the ".JK" suffix. universe:sync copies membership to stocks.is_lq45.
 * 'sector' is only a starting value; Yahoo provides sector and industry later.
 */

return [

    'lq45' => [
        'AADI' => ['name' => 'Adaro Andalan Indonesia Tbk', 'sector' => 'Energy'],
        'ADMR' => ['name' => 'Alamtri Minerals Indonesia Tbk', 'sector' => 'Energy'],
        'ADRO' => ['name' => 'Alamtri Resources Indonesia Tbk', 'sector' => 'Energy'],
        'AKRA' => ['name' => 'AKR Corporindo Tbk', 'sector' => 'Energy'],
        'AMMN' => ['name' => 'Amman Mineral Internasional Tbk', 'sector' => 'Basic Materials'],
        'AMRT' => ['name' => 'Sumber Alfaria Trijaya Tbk', 'sector' => 'Consumer Defensive'],
        'ANTM' => ['name' => 'Aneka Tambang Tbk', 'sector' => 'Basic Materials'],
        'ASII' => ['name' => 'Astra International Tbk', 'sector' => 'Consumer Cyclical'],
        'BBCA' => ['name' => 'Bank Central Asia Tbk', 'sector' => 'Financial Services'],
        'BBNI' => ['name' => 'Bank Negara Indonesia (Persero) Tbk', 'sector' => 'Financial Services'],
        'BBRI' => ['name' => 'Bank Rakyat Indonesia (Persero) Tbk', 'sector' => 'Financial Services'],
        'BBTN' => ['name' => 'Bank Tabungan Negara (Persero) Tbk', 'sector' => 'Financial Services'],
        'BMRI' => ['name' => 'Bank Mandiri (Persero) Tbk', 'sector' => 'Financial Services'],
        'BRPT' => ['name' => 'Barito Pacific Tbk', 'sector' => 'Basic Materials'],
        'BUMI' => ['name' => 'Bumi Resources Tbk', 'sector' => 'Energy'],
        'CPIN' => ['name' => 'Charoen Pokphand Indonesia Tbk', 'sector' => 'Consumer Defensive'],
        'CUAN' => ['name' => 'Petrindo Jaya Kreasi Tbk', 'sector' => 'Energy'],
        'DEWA' => ['name' => 'Darma Henwa Tbk', 'sector' => 'Energy'],
        'EMTK' => ['name' => 'Elang Mahkota Teknologi Tbk', 'sector' => 'Communication Services'],
        'ENRG' => ['name' => 'Energi Mega Persada Tbk', 'sector' => 'Energy'],
        'ESSA' => ['name' => 'Essa Industries Indonesia Tbk', 'sector' => 'Energy'],
        'EXCL' => ['name' => 'XL Axiata Tbk', 'sector' => 'Communication Services'],
        'GOTO' => ['name' => 'GoTo Gojek Tokopedia Tbk', 'sector' => 'Technology'],
        'HRTA' => ['name' => 'Hartadinata Abadi Tbk', 'sector' => 'Consumer Cyclical'],
        'ICBP' => ['name' => 'Indofood CBP Sukses Makmur Tbk', 'sector' => 'Consumer Defensive'],
        'INCO' => ['name' => 'Vale Indonesia Tbk', 'sector' => 'Basic Materials'],
        'INDF' => ['name' => 'Indofood Sukses Makmur Tbk', 'sector' => 'Consumer Defensive'],
        'INDY' => ['name' => 'Indika Energy Tbk', 'sector' => 'Energy'],
        'INKP' => ['name' => 'Indah Kiat Pulp & Paper Tbk', 'sector' => 'Basic Materials'],
        'ISAT' => ['name' => 'Indosat Tbk', 'sector' => 'Communication Services'],
        'ITMG' => ['name' => 'Indo Tambangraya Megah Tbk', 'sector' => 'Energy'],
        'JPFA' => ['name' => 'Japfa Comfeed Indonesia Tbk', 'sector' => 'Consumer Defensive'],
        'KLBF' => ['name' => 'Kalbe Farma Tbk', 'sector' => 'Healthcare'],
        'MAPI' => ['name' => 'Mitra Adiperkasa Tbk', 'sector' => 'Consumer Cyclical'],
        'MBMA' => ['name' => 'Merdeka Battery Materials Tbk', 'sector' => 'Basic Materials'],
        'MDKA' => ['name' => 'Merdeka Copper Gold Tbk', 'sector' => 'Basic Materials'],
        'MEDC' => ['name' => 'Medco Energi Internasional Tbk', 'sector' => 'Energy'],
        'PGAS' => ['name' => 'Perusahaan Gas Negara Tbk', 'sector' => 'Utilities'],
        'PGEO' => ['name' => 'Pertamina Geothermal Energy Tbk', 'sector' => 'Utilities'],
        'PTBA' => ['name' => 'Bukit Asam Tbk', 'sector' => 'Energy'],
        'SCMA' => ['name' => 'Surya Citra Media Tbk', 'sector' => 'Communication Services'],
        'TLKM' => ['name' => 'Telkom Indonesia (Persero) Tbk', 'sector' => 'Communication Services'],
        'UNTR' => ['name' => 'United Tractors Tbk', 'sector' => 'Industrials'],
        'UNVR' => ['name' => 'Unilever Indonesia Tbk', 'sector' => 'Consumer Defensive'],
        'WIFI' => ['name' => 'Solusi Sinergi Digital Tbk', 'sector' => 'Communication Services'],
    ],

    // The source file should hold at least this many issuers, or universe:sync refuses to run
    // (a truncated file would otherwise mark most of the Universe Inactive).
    'minimum_rows' => 100,

    'indices' => [
        '^JKSE' => 'IHSG (Jakarta Composite)',
        '^JKLQ45' => 'LQ45',
    ],

];
