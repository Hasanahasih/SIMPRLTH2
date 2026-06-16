<?php
// index.php — redirect to login or dashboard
require_once 'includes/functions.php';
if(isLogin()){
  $u=me();
  redirect($u['role']==='pemohon'?BASE_URL.'/user/dashboard.php':BASE_URL.'/admin/dashboard.php');
} else {
  redirect(BASE_URL.'/login.php');
}
