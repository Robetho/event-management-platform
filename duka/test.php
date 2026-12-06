<?php
require_once 'config.php';
require_once 'helpers.php';
require_once 'lang.php';

echo "<h1>Jaribio la Lugha</h1>";
echo "<p><b>Lugha:</b> " . lugha() . "</p>";
echo "<p><b>t('dashboard'):</b> " . t('dashboard') . "</p>";
echo "<p><b>t('jumla_kuu'):</b> " . t('jumla_kuu') . "</p>";
echo "<p><b>t('cash_in_hand'):</b> " . t('cash_in_hand') . "</p>";
echo "<p><b>t('withdraw'):</b> " . t('withdraw') . "</p>";
echo "<p><b>t('deposit'):</b> " . t('deposit') . "</p>";
echo "<hr>";
echo "<a href='?lang=sw'>Kiswahili</a> | <a href='?lang=en'>English</a>";
?>