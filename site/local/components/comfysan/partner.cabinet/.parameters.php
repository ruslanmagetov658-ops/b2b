<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) { die(); }
$defaults = require __DIR__.'/config.php';
$arComponentParameters = array('GROUPS' => array(), 'PARAMETERS' => array());
$names = array('WELCOME' => 'Приветствие', 'INTRO' => 'Вводный текст', 'MATERIALS_TITLE' => 'Заголовок материалов', 'CONTACTS_TITLE' => 'Заголовок контактов', 'DOCUMENTS_TITLE' => 'Заголовок документов', 'NEWS_TITLE' => 'Заголовок новостей', 'PENDING_TITLE' => 'Заголовок до подтверждения', 'PENDING_TEXT' => 'Текст до подтверждения');
foreach ($names as $key => $name) { $arComponentParameters['PARAMETERS'][$key] = array('PARENT' => 'BASE', 'NAME' => $name, 'TYPE' => 'STRING', 'DEFAULT' => $defaults[$key]); }
