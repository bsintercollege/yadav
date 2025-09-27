<?php
$conn=new mysqli('localhost','root','','school_db');
if($conn->connect_error){ die("DB Error"); }

if(isset($_GET['id'])){
  $id=intval($_GET['id']);
  $res=$conn->query("SELECT * FROM fee_records WHERE id=$id");
  echo json_encode($res->fetch_assoc());
}elseif(isset($_GET['all'])){
  $res=$conn->query("SELECT * FROM fee_records ORDER BY id DESC");
  $arr=[]; while($row=$res->fetch_assoc()) $arr[]=$row;
  echo json_encode($arr);
}
?>
