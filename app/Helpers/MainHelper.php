<?php 

use Illuminate\Support\Facades\Session;
use App\Models\AccessMenu;

if (!function_exists('getAccessMenu')) {
    function getAccessMenu($menuId,$access)
    {
        
        $roleId = Session::get('role_id');
        
        if (!$roleId && auth()->check()) {
            $roleId = auth()->user()->role_id;
        }
        
        $roleId = intval($roleId);
        $menuId = intval($menuId);
        
        if ($roleId == 1) {
            return true;
        }
    
        try {

            $hasAccess = AccessMenu::where('menu_id', $menuId)
                ->where('role_id', $roleId)
                ->where($access, 1)
                ->exists();
            
            if (!$hasAccess) {
                
                redirect()->route('403')->send();
                exit;
            }

            return true;
            
        } catch (Exception $e) {
            
            redirect()->route('403')->send();
            return false;
        }    

    }
}

if (!function_exists('canAccess')) {
    function canAccess($menuId,$access)
    {
                
        $roleId = Session::get('role_id');
        
        if (!$roleId && auth()->check()) {
            $roleId = auth()->user()->role_id;
        }
        
        $roleId = intval($roleId);
        $menuId = intval($menuId);
        
        if ($roleId == 1) {
            return true;
        }
        
        try {
            $hasAccess = AccessMenu::where('menu_id', $menuId)
                ->where('role_id', $roleId)
                ->where($access, 1)
                ->exists();
            
            if (!$hasAccess) {
                return false;
            }

            return true;
            
        } catch (Exception $e) {
            
            return false;
        }   
    }
}

if (!function_exists('formatPhoneNomorTo628')) {
  function formatPhoneNomorTo628($nomor) {
      $nomor = preg_replace('/[^0-9]/', '', $nomor);
      
      if (substr($nomor, 0, 2) === '62') {
          return $nomor;
      }
      
      if (substr($nomor, 0, 1) === '0') {
          return '62' . substr($nomor, 1);
      }
      
      return '62' . $nomor;
  }
}

if (!function_exists('formatLongDateIndo')) {
  function formatLongDateIndo($tanggal) {
      $bulan = [
          1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
          'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
      ];
      
      $timestamp = strtotime($tanggal);
      $hari = date('j', $timestamp);
      $bln = $bulan[(int)date('n', $timestamp)];
      $tahun = date('Y', $timestamp);
      
      return "$hari $bln $tahun";
  }
}

if (!function_exists('formatShortDateIndo')) {
  function formatShortDateIndo($tanggal) {
      $bulan = [
          1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
          'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'
      ];
      
      $timestamp = strtotime($tanggal);
      $hari = date('j', $timestamp);
      $bln = $bulan[(int)date('n', $timestamp)];
      $tahun = date('Y', $timestamp);
      
      return "$hari $bln $tahun";
  }
}

if (!function_exists('formatShortDateIndoWithoutYear')) {
  function formatShortDateIndoWithoutYear($tanggal) {
      $bulan = [
          1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
          'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'
      ];
      
      $timestamp = strtotime($tanggal);
      $hari = date('j', $timestamp);
      $bln = $bulan[(int)date('n', $timestamp)];
      $tahun = date('Y', $timestamp);
      
      return "$hari $bln";
  }
}

if (!function_exists('formatRupiah')) {
  function formatRupiah($number) {
      return number_format($number, 0, ',', '.');
}
}