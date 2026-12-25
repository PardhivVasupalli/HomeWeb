<?php

require_once "../config.php";
require_once "../includes/storage.php";

header("Content-Type: application/json");

$folder = $_GET["folder"] ?? "";
$filter = $_GET["filter"] ?? "";

$storagePath = getStoragePath();
$storageRoot = getStorageRoot();
$filterExtensions = [
    "videos" => ["mp4", "mkv", "avi", "webm", "mov"],
    "photos" => ["jpg", "jpeg", "png", "gif", "webp", "bmp"],
    "music" => ["mp3", "wav", "flac", "m4a", "aac"],
    "documents" => ["pdf", "doc", "docx", "txt", "ppt", "pptx", "xls", "xlsx"]
];

function buildItemData($fullPath, $relativePath) {
    $name = basename($fullPath);
    $type = is_dir($fullPath) ? "folder" : "file";

    return [
        "name"=>$name,
        "path"=>trim(str_replace("\\", "/", $relativePath), "/"),
        "parent"=>trim(str_replace("\\", "/", dirname($relativePath)), "."),
        "type"=>$type,
        "extension"=>strtolower(pathinfo($name,PATHINFO_EXTENSION)),
        "size"=>is_file($fullPath) ? filesize($fullPath):0,
        "modified"=>date("d M Y H:i",filemtime($fullPath)),
        "modifiedTimestamp"=>filemtime($fullPath)
    ];
}

if($filter !== ""){
    if($storageRoot === false){
        echo json_encode([]);
        exit();
    }

    $items = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($storageRoot, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach($iterator as $entry){
        $fullPath = $entry->getPathname();
        $relativePath = trim(str_replace("\\", "/", substr($fullPath, strlen($storageRoot))), "/");
        if ($relativePath === RECYCLE_BIN_NAME || strpos($relativePath, RECYCLE_BIN_NAME . '/') === 0) {
            continue;
        }
        $extension = strtolower(pathinfo($entry->getFilename(), PATHINFO_EXTENSION));
        $matches = false;

        if($filter === "folders"){
            $matches = $entry->isDir();
        }elseif($filter === "files"){
            $matches = $entry->isFile();
        }elseif(isset($filterExtensions[$filter])){
            $matches = $entry->isFile() && in_array($extension, $filterExtensions[$filter], true);
        }

        if($matches){
            $items[] = buildItemData($fullPath, $relativePath);
        }
    }

    usort($items, function($a, $b){
        if($a["type"] !== $b["type"]){
            return $a["type"] === "folder" ? -1 : 1;
        }

        return strcasecmp($a["path"], $b["path"]);
    });

    echo json_encode($items);
    exit();
}

$currentPath = realpath($storagePath . "/" . $folder);

if (!isAllowedStorageFolderPath($currentPath)) {

    echo json_encode([]);

    exit();

}

$folders = [];
$files = [];

foreach(scandir($currentPath) as $item){

    if($item=="." || $item==".." || $item === RECYCLE_BIN_NAME)
        continue;

    $fullPath = $currentPath . DIRECTORY_SEPARATOR . $item;

    $data = buildItemData($fullPath, trim($folder ? $folder . "/" . $item : $item, "/"));

    if(is_dir($fullPath)){

        $folders[]=$data;

    }else{

        $files[]=$data;

    }

}

$items=array_merge($folders,$files);

echo json_encode($items);
