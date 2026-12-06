<?php
// ============================================================
// LANG - Lugha (Kiswahili + English)
// ============================================================

// Chagua lugha — LAZIMA iwe 'sw' au 'en' TU
// (Kinga: kama Google Translate au kitu kingine kitaweka 'fr' au nyingine, inarudi 'sw')
if (isset($_GET['lang']) && in_array($_GET['lang'], ['sw', 'en'])) {
    $_SESSION['lang'] = $_GET['lang'];
}

if (!isset($_SESSION['lang']) || !in_array($_SESSION['lang'], ['sw', 'en'])) {
    $_SESSION['lang'] = 'sw';
}

$LANG = $_SESSION['lang'];

$TEXT = [
    'sw' => [
        // Sidebar
        'dashboard' => 'Dashboard',
        'duka' => 'Duka la Nguo',
        'uwakala' => 'Uwakala',
        'historia' => 'Historia',
        'ripoti' => 'Ripoti',
        'toka' => 'Toka',

        // Dashboard
        'jumla_kuu' => 'JUMLA KUU',
        'jumla_float' => 'JUMLA YA FLOAT',
        'cash_in_hand' => 'PESA TASLIMU',
        'mauzo_nguo' => 'MAUZO YA NGUO',
        'faida_lipa' => 'FAIDA (LIPA)',
        'mtaji' => 'MTAJI',
        'matumizi' => 'MATUMIZI',
        'float_mitandao' => 'Float za Mitandao ya Simu',
        'float_lipa' => 'Float za Lipa Namba',
        'float_benki' => 'Float za Benki',
        'float_sub' => 'Float + Pesa Taslimu + Mtaji − Matumizi',

        // Vitufe
        'withdraw' => 'Toa',
        'deposit' => 'Weka',
        'faida' => 'Faida',
        'ongeza' => 'Ongeza',
        'toa' => 'Toa',
        'weka' => 'Weka',

        // Duka
        'ongeza_mauzo' => 'Ongeza Mauzo ya Nguo',
        'tarehe' => 'Tarehe',
        'maelezo_nguo' => 'Maelezo ya Nguo',
        'kiasi_tzs' => 'Kiasi (TZS)',
        'orodha_mauzo' => 'Orodha ya Mauzo',
        'jumla_mauzo' => 'JUMLA YA MAUZO',
        'mauzo_leo' => 'MAUZO YA LEO',
        'hakuna_mauzo' => 'Hakuna mauzo bado.',

        // Uwakala
        'weka_cash' => 'Weka kiasi cha pesa taslimu ulicho nacho',
        'cash_sasa' => 'Pesa Taslimu ya sasa',
        'maelezo' => 'Maelezo',
        'kiasi' => 'Kiasi (TZS)',
        'jumla_matumizi' => 'Jumla ya Matumizi',
        'ongeza_mtaji' => 'Ongeza Mtaji (TZS)',
        'jumla_mtaji' => 'Jumla ya Mtaji',
        'hakuna_matumizi' => 'Hakuna matumizi bado.',
        'hakuna_mtaji' => 'Hakuna mtaji bado.',

        // Modals
        'jina_namba' => 'Jina la Namba/Benki',
        'aina_mabadiliko' => 'Aina ya Mabadiliko',
        'withdraw_desc' => 'Toa (Pesa Taslimu inapungua, Float inaongezeka)',
        'deposit_desc' => 'Weka (Float inapungua, Pesa Taslimu inaongezeka)',
        'maelezo_hiari' => 'Maelezo (hiari)',
        'thibitisha' => 'Thibitisha',
        'ongeza_faida' => 'Ongeza Faida',
        'kiasi_faida' => 'Kiasi cha Faida (TZS)',

        // Historia
        'historia_yote' => 'Historia ya Miamala Yote',
        'hakuna_historia' => 'Hakuna historia bado.',

        // Toast
        'imefanikiwa' => 'Imefanikiwa',
        'kosa' => 'Kosa',
        'cash_haikutoshi' => 'Pesa taslimu haitoshi!',
        'float_haikutoshi' => 'Float haitoshi!',
        'weka_kiasi_sahihi' => 'Weka kiasi sahihi!',
        'weka_maelezo' => 'Weka maelezo!',
        'futa_uthibitisho' => 'Una uhakika unataka kufuta?',
    ],

    'en' => [
        // Sidebar
        'dashboard' => 'Dashboard',
        'duka' => 'Clothing Shop',
        'uwakala' => 'Agency Services',
        'historia' => 'History',
        'ripoti' => 'Reports',
        'toka' => 'Logout',

        // Dashboard
        'jumla_kuu' => 'GRAND TOTAL',
        'jumla_float' => 'TOTAL FLOAT',
        'cash_in_hand' => 'CASH IN HAND',
        'mauzo_nguo' => 'CLOTHING SALES',
        'faida_lipa' => 'PROFIT (LIPA)',
        'mtaji' => 'CAPITAL',
        'matumizi' => 'EXPENSES',
        'float_mitandao' => 'Mobile Network Floats',
        'float_lipa' => 'Lipa Number Floats',
        'float_benki' => 'Bank Floats',
        'float_sub' => 'Float + Cash + Capital − Expenses',

        // Vitufe
        'withdraw' => 'Withdraw',
        'deposit' => 'Deposit',
        'faida' => 'Profit',
        'ongeza' => 'Add',
        'toa' => 'Remove',
        'weka' => 'Set',

        // Duka
        'ongeza_mauzo' => 'Add Clothing Sale',
        'tarehe' => 'Date',
        'maelezo_nguo' => 'Clothing Description',
        'kiasi_tzs' => 'Amount (TZS)',
        'orodha_mauzo' => 'Sales List',
        'jumla_mauzo' => 'TOTAL SALES',
        'mauzo_leo' => "TODAY'S SALES",
        'hakuna_mauzo' => 'No sales yet.',

        // Uwakala
        'weka_cash' => 'Set the cash amount you have',
        'cash_sasa' => 'Current Cash In Hand',
        'maelezo' => 'Description',
        'kiasi' => 'Amount (TZS)',
        'jumla_matumizi' => 'Total Expenses',
        'ongeza_mtaji' => 'Add Capital (TZS)',
        'jumla_mtaji' => 'Total Capital',
        'hakuna_matumizi' => 'No expenses yet.',
        'hakuna_mtaji' => 'No capital yet.',

        // Modals
        'jina_namba' => 'Number/Bank Name',
        'aina_mabadiliko' => 'Change Type',
        'withdraw_desc' => 'Withdraw (Cash decreases, Float increases)',
        'deposit_desc' => 'Deposit (Float decreases, Cash increases)',
        'maelezo_hiari' => 'Description (optional)',
        'thibitisha' => 'Confirm',
        'ongeza_faida' => 'Add Profit',
        'kiasi_faida' => 'Profit Amount (TZS)',

        // Historia
        'historia_yote' => 'All Transactions History',
        'hakuna_historia' => 'No history yet.',

        // Toast
        'imefanikiwa' => 'Success',
        'kosa' => 'Error',
        'cash_haikutoshi' => 'Insufficient cash!',
        'float_haikutoshi' => 'Insufficient float!',
        'weka_kiasi_sahihi' => 'Enter a valid amount!',
        'weka_maelezo' => 'Enter description!',
        'futa_uthibitisho' => 'Are you sure you want to delete?',
    ]
];

function t($key) {
    global $TEXT, $LANG;
    if (isset($TEXT[$LANG]) && isset($TEXT[$LANG][$key])) {
        return $TEXT[$LANG][$key];
    }
    return $key;
}

function lugha() {
    global $LANG;
    return $LANG;
}
?>