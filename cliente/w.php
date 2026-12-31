<?php
$p1 = "[41,21526,181304,";
$servers = array();
$ip = gethostbyname('127.0.0.1'); //IP DE NUESTRO SERVIDOR EN ESTE CASO ES 127.0.0.1 POR DEFECTO DE XAMPP !! 
$servers[0] = array(
    "Rank Altos",
    "$ip",
    9002,          //port
    1497,
    4000,
    7,
    23);
    
$servers[1] = array(
    "Test",
	"$ip",
    9002,        //port
    0,           //user_online  
    4000,        //max user
    0,           //min_rank
    6);          //max_rank

$servers[3] = array(
    "GM Server",
    "$ip",
    9002,        //port
    0,           //user_online  
    4000,        //max user
    24,           //min_rank
    24);          //max_rank



$sn = "";
$tx = 0;
$mx = count($servers);
foreach ($servers as $sp) {
    $sn .= "[\"" . $sp[0] . "\", \"" . $sp[1] . "\", " . $sp[2] . "," . $sp[3] . "," .
        $sp[4] . "," . $sp[5] . "," . $sp[6] . "]";
    if ($tx < $mx - 1)
        $sn .= ",";
    $tx++;
}

echo $p1 . $sn . "]";
?>