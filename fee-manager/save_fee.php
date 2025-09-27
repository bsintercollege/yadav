<?php
$conn=new mysqli('localhost','root','','school_db');
if($conn->connect_error){ die("DB Error"); }

$data=json_decode(file_get_contents('php://input'),true);
$receipt_no=$data['receiptNo'];
$student_name=$data['studentName'];
$adm_no=$data['admNo'];
$class_section=$data['classSection'];
$payment_mode=$data['paymentMode'];
$payment_date=$data['date'];
$fee_heads=json_encode($data['feeHeads']);
$total=$data['total'];

$stmt=$conn->prepare("INSERT INTO fee_records (receipt_no,student_name,adm_no,class_section,payment_mode,payment_date,fee_heads,total) VALUES (?,?,?,?,?,?,?,?)");
$stmt->bind_param("sssssssd",$receipt_no,$student_name,$adm_no,$class_section,$payment_mode,$payment_date,$fee_heads,$total);
$stmt->execute();
$stmt->close();
$conn->close();
echo "Record saved successfully!";
?>
