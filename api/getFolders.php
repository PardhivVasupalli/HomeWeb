<?php

require_once "../config.php";
require_once "../includes/storage.php";

header("Content-Type: application/json");

$folder = $_GET["folder"] ?? "";

$storagePath = getStoragePath();
$storageRoot = getStorageRoot();

$currentPath = realpath($storagePath . "/" . $folder);

if (!isAllowedStorageFolderPath($currentPath)) {

    echo json_encode([]);

    exit();

}

$items = [];

foreach(scandir($currentPath) as $item){

    if($item=="." || $item==".." || $item === RECYCLE_BIN_NAME)
        continue;

    $fullPath = $currentPath . DIRECTORY_SEPARATOR . $item;

    if(!is_dir($fullPath))
        continue;

    $items[]=[

        "name"=>$item,

        "type"=>"folder",

        "extension"=>strtolower(pathinfo($item,PATHINFO_EXTENSION))

    ];

}

echo json_encode($items);
