<?php
/**
 * Parity harness, plugin side: renders each case in cases.json through the
 * real snippet engine with minimal WordPress shims. Run via run.sh.
 */
define('ABSPATH', '/');
$GLOBALS['opt'] = array('instance_url'=>'https://x.test','username'=>'','theme'=>'','locale'=>'','primary_color'=>'','layout'=>'','initial_height'=>'','max_width'=>'');
if (!function_exists('get_option')) {
function get_option($k,$d=false){ return $GLOBALS['opt']; }
function wp_parse_args($a,$b){ return array_merge($b,$a); }
function untrailingslashit($s){ return rtrim($s,'/\\'); }
function __($s){ return $s; }
function esc_attr($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8', false); }
function esc_html($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8', false); }
function esc_url($s){ return str_replace('&','&#038;',(string)$s); }
function wp_strip_all_tags($s){ return strip_tags($s); }
}
require $argv[1].'/includes/class-tymeslot-settings.php';
require $argv[1].'/includes/class-tymeslot-snippet.php';
$cases = json_decode(file_get_contents($argv[2]), true);
foreach ($cases as $i => $c) {
  $args = array('username'=>$c['u']);
  foreach (array('page'=>'page','type'=>'meeting_type','locale'=>'locale','theme'=>'theme','primary_color'=>'primary_color','layout'=>'layout','initial_height'=>'initial_height','max_width'=>'max_width') as $k=>$a) if (isset($c[$k])) $args[$a]=$c[$k];
  echo "=== ".($i+1)." ".$c['mode']."\n".Tymeslot_Snippet::render($c['mode'], $args)."\n";
}
