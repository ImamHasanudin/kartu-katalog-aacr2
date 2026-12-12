<?php
/**
 * Plugin Name: Kartu Katalog AACR2
 * Plugin URI: -
 * Description: Cetak kartu katalog AACR2
 * Version: 1.0.0
 * Author: Imam Hasanudin
 * Author URI: -
 */

// get plugin instance
$plugin = \SLiMS\Plugins::getInstance();

// daftarkan submenu pada modul Bibliografi
$plugin->registerMenu('bibliography', 'Kartu Katalog AACR2', __DIR__ . '/index.php');
