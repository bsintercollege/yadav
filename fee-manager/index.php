<?php
$conn = new mysqli('localhost','root','','school_db');
if($conn->connect_error){ die("Database connection failed."); }
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>B S Inter College </title>
<style>
body{font-family:Arial,sans-serif;background:#f4f4f4;margin:0;padding:16px;color:#222}
h1{text-align:center;font-size:22px;margin-bottom:16px}
.container{display:flex;gap:16px;max-width:1200px;margin:0 auto;flex-wrap:wrap}
.card{background:#fff;padding:16px;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,0.06);flex:1;min-width:300px}
label{display:block;margin-top:10px;font-weight:600}
input,select{width:100%;padding:6px;margin-top:4px;border-radius:4px;border:1px solid #ccc}
.btn{margin-top:12px;padding:8px 12px;border:none;border-radius:5px;cursor:pointer;background:#2b8bd6;color:#fff}
.btn.secondary{background:#27ae60}
.btn.warn{background:#e67e22}
.fee-rows{margin-top:10px}
.row-flex{display:flex;gap:8px;margin-top:8px}
.row-flex input{flex:1}
.records-list{margin-top:12px;max-height:400px;overflow:auto}
.muted{font-size:13px;color:#555}
table{width:100%;border-collapse: collapse;margin-top:8px}
th,td{border:1px solid #ccc;padding:6px;text-align:left}
th{background:#2b8bd6;color:#fff}

/* ---------- Receipt Styles ---------- */
.receipt{width:100%;border:2px solid #2b8bd6;padding:10px;margin-bottom:12px;border-radius:6px;background:#eef5fc;page-break-inside:avoid;}
.receipt .header{text-align:center;margin-bottom:6px}
.receipt .school-box{border:1px solid #3498db;padding:8px;border-radius:6px;margin-bottom:6px;background:#d9eaff}
.receipt .details{font-size:14px;margin-bottom:6px}
.receipt table{width:100%;border-collapse: collapse}
.receipt table th,.receipt table td{border:1px solid #333;padding:4px}
.receipt table th{background:#3498db;color:#fff}
.receipt .signature{margin-top:20px;text-align:right}

/* Print settings */
@media print{
  body *{visibility:hidden;}
  #printArea,#printArea *{visibility:visible;}
  #printArea{position:absolute;left:0;top:0;width:100%;}
}
</style>
</head>
<body>

<h1>S Inter College — Fee Manager</h1>
<div class="container">
  <!-- Left: Form -->
  <div class="card">
    <strong>New / Edit Fee Record</strong>
    <label>Receipt No.
      <input type="text" id="receiptNo">
    </label>
    <label>Date
      <input type="date" id="paymentDate">
    </label>
    <label>Student Name
      <input type="text" id="studentName" placeholder="Rohan Sharma">
    </label>
    <label>Admission No
      <input type="text" id="admNo" placeholder="AD-10025">
    </label>
    <label>Class / Section
      <input type="text" id="studentClass" placeholder="Class X - A">
    </label>
    <label>Payment Mode
      <select id="paymentMode">
        <option>Cash</option>
        <option>UPI</option>
        <option>Cheque</option>
        <option>Other</option>
      </select>
    </label>

    <div class="fee-rows">
      <strong>Fee Heads</strong>
      <div id="feeRowsContainer"></div>
      <button type="button" class="btn small" id="addFeeRowBtn">+ Add Fee Head</button>
      <div style="margin-top:6px"><strong>Total: ₹ <span id="totalAmount">0</span></strong></div>
    </div>

    <button class="btn" id="saveRecordBtn">💾 Save Record</button>
    <button class="btn secondary" id="clearFormBtn">Clear Form</button>
  </div>

  <!-- Right: Saved Records -->
  <div class="card">
    <strong>Paid Fee Records</strong>
    <div class="records-list" id="recordsList">
    <?php
      $res=$conn->query("SELECT * FROM fee_records ORDER BY id DESC");
      if($res->num_rows==0){ echo "<div class='muted'>No records found</div>"; }
      else{
        echo "<table><thead><tr><th>Select</th><th>Receipt No</th><th>Name</th><th>Class</th><th>Date</th><th>Amount</th></tr></thead><tbody>";
        while($row=$res->fetch_assoc()){
          echo "<tr>
            <td><input type='checkbox' data-id='".$row['id']."'></td>
            <td>".$row['receipt_no']."</td>
            <td>".$row['student_name']."</td>
            <td>".$row['class_section']."</td>
            <td>".$row['payment_date']."</td>
            <td>₹ ".number_format($row['total'],2)."</td>
          </tr>";
        }
        echo "</tbody></table>";
      }
    ?>
    </div>
    <button class="btn" id="printSingleBtn">Print Selected (Half A4)</button>
    <button class="btn secondary" id="printAllBtn">Print All Paid Fees</button>
  </div>
</div>

<div id="printArea" style="display:none;"></div>

<script>
// Utility
const $=id=>document.getElementById(id);

// Fee Rows
function createFeeRow(desc='',amt=''){
  const div=document.createElement('div');
  div.className='row-flex';
  div.innerHTML=`<input type="text" class="fee-desc" placeholder="Fee Head" value="${desc}">
                 <input type="number" class="fee-amt" placeholder="Amount" value="${amt}">
                 <button type="button">✖</button>`;
  div.querySelector('button').onclick=()=>{ div.remove(); updateTotal(); };
  div.querySelector('.fee-amt').oninput=updateTotal;
  return div;
}
function addFeeRow(desc='',amt=''){ $('feeRowsContainer').appendChild(createFeeRow(desc,amt)); updateTotal(); }
function updateTotal(){ let sum=0; document.querySelectorAll('.fee-amt').forEach(i=>sum+=parseFloat(i.value)||0); $('totalAmount').innerText=sum.toLocaleString('en-IN'); }

// Form
function clearForm(){
  $('receiptNo').value='RPT-'+Date.now();
  $('paymentDate').value=new Date().toISOString().slice(0,10);
  $('studentName').value=''; $('admNo').value=''; $('studentClass').value=''; $('paymentMode').value='Cash';
  $('feeRowsContainer').innerHTML=''; addFeeRow('Tuition Fee',5000); addFeeRow('Annual Fee',1500);
}

// Build Receipt HTML
function buildReceiptHTML(r){
  let feeHeads=JSON.parse(r.fee_heads);
  let rows=''; feeHeads.forEach((f,i)=>rows+=`<tr><td>${i+1}</td><td>${f.desc}</td><td style="text-align:right">₹ ${f.amount.toLocaleString('en-IN')}</td></tr>`);
  return `<div class="receipt">
    <div class="school-box"><strong>B S Inter College</strong><br>Address: Narayanpur Teju, Dilari Moradabad<br>Phone: 8006209405 | 9927302096<br>Email: bsicnarayanpurteju@gmail.com</div>
    <div class="header"><h2>Fee Receipt</h2></div>
    <div class="details"><strong>Receipt No:</strong> ${r.receipt_no} | <strong>Date:</strong> ${r.payment_date}<br>
    <strong>Student:</strong> ${r.student_name} | <strong>Adm No:</strong> ${r.adm_no} | <strong>Class:</strong> ${r.class_section}<br>
    <strong>Payment Mode:</strong> ${r.payment_mode}</div>
    <table><thead><tr><th>S.No</th><th>Fee Head</th><th>Amount (₹)</th></tr></thead><tbody>${rows}
    <tr><td colspan="2" style="text-align:right"><strong>Total</strong></td><td style="text-align:right"><strong>₹ ${parseFloat(r.total).toLocaleString('en-IN')}</strong></td></tr></tbody></table>
    <div class="signature">Authorized Signature: ___________</div>
  </div>`;
}

// Save record via AJAX
$('saveRecordBtn').onclick=()=>{
  const fees=[]; document.querySelectorAll('.row-flex').forEach(r=>{
    const d=r.querySelector('.fee-desc').value;
    const a=parseFloat(r.querySelector('.fee-amt').value)||0;
    if(d && a>0) fees.push({desc:d,amount:a});
  });
  const total=fees.reduce((s,f)=>s+f.amount,0);
  const data={
    receiptNo:$('receiptNo').value,
    studentName:$('studentName').value,
    admNo:$('admNo').value,
    classSection:$('studentClass').value,
    paymentMode:$('paymentMode').value,
    date:$('paymentDate').value,
    feeHeads:fees,
    total:total
  };
  fetch('save_fee.php',{
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body:JSON.stringify(data)
  }).then(r=>r.text()).then(resp=>{ alert(resp); location.reload(); });
}

// Print Single
$('printSingleBtn').onclick=()=>{
  const sel=Array.from(document.querySelectorAll('#recordsList input[type="checkbox"]:checked'));
  if(sel.length===0){ alert('Select record'); return; }
  const id=sel[0].dataset.id;
  fetch(`get_fee.php?id=${id}`).then(r=>r.json()).then(rdata=>{
    $('printArea').innerHTML=buildReceiptHTML(rdata); $('printArea').style.display='block'; window.print();
  });
}

// Print All Paid Fees
$('printAllBtn').onclick=()=>{
  fetch('get_fee.php?all=1').then(r=>r.json()).then(list=>{
    let html=''; list.forEach(r=>{ html+=buildReceiptHTML(r); });
    $('printArea').innerHTML=html; $('printArea').style.display='block'; window.print();
  });
}

// Init
window.onload=()=>{ clearForm(); }
</script>

</body>
</html>
- --- IGNORE ---
File: save_fee.php