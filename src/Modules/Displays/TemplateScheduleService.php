<?php
namespace HMD\Modules\Displays;
defined('ABSPATH') || exit;
final class TemplateScheduleService {
 private static function key(int $id):string{return 'hmd_display_schedule_'.$id;}
 public static function rules(int $id):array{$r=get_option(self::key($id),[]);return is_array($r)?$r:[];}
 public static function save(int $id,$raw):void{
  $rows=is_array($raw)?$raw:[];$out=[];
  foreach($rows as $r){if(!is_array($r))continue;$tpl=sanitize_text_field($r['template_id']??'');if($tpl==='')continue;
   $days=array_values(array_intersect(array_map('absint',(array)($r['days']??[])),[1,2,3,4,5,6,7]));
   $start=preg_match('/^\d{2}:\d{2}$/',(string)($r['start']??''))?(string)$r['start']:'00:00';
   $end=preg_match('/^\d{2}:\d{2}$/',(string)($r['end']??''))?(string)$r['end']:'23:59';
   $from=preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)($r['date_from']??''))?(string)$r['date_from']:'';
   $to=preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)($r['date_to']??''))?(string)$r['date_to']:'';
   $out[]=['enabled'=>!empty($r['enabled']),'name'=>sanitize_text_field($r['name']??'Programación'),'template_id'=>$tpl,'days'=>$days,'start'=>$start,'end'=>$end,'date_from'=>$from,'date_to'=>$to,'priority'=>max(0,min(999,absint($r['priority']??10)))];
  } update_option(self::key($id),$out,false);
 }
 private static function active(array $r,\DateTimeImmutable $now):bool{
  if(empty($r['enabled']))return false;$date=$now->format('Y-m-d');if(($r['date_from']??'')!==''&&$date<$r['date_from'])return false;if(($r['date_to']??'')!==''&&$date>$r['date_to'])return false;
  $days=$r['days']??[];$time=$now->format('H:i');$start=$r['start']??'00:00';$end=$r['end']??'23:59';$dow=(int)$now->format('N');
  if($start<=$end)return (!$days||in_array($dow,$days,true))&&$time>=$start&&$time<$end;
  if($time>=$start)return (!$days||in_array($dow,$days,true));
  $prev=$dow===1?7:$dow-1;return $time<$end&&(!$days||in_array($prev,$days,true));
 }
 public static function resolve(array $display):array{
  $tz=wp_timezone();$now=new \DateTimeImmutable('now',$tz);$matches=[];
  foreach(self::rules((int)($display['id']??0)) as $i=>$r)if(self::active($r,$now)){$r['_i']=$i;$matches[]=$r;}
  usort($matches,fn($a,$b)=>(int)$b['priority']<=>(int)$a['priority']?:$a['_i']<=>$b['_i']);
  if($matches){$r=$matches[0];return ['template_id'=>(string)$r['template_id'],'source'=>'schedule','rule'=>$r['name'],'priority'=>(int)$r['priority']];}
  return ['template_id'=>(string)($display['template_id']??''),'source'=>'base','rule'=>'Template base','priority'=>0];
 }
 public static function nextChange(array $display):string{
  $tz=wp_timezone();$now=new \DateTimeImmutable('now',$tz);$current=self::resolve($display)['template_id'];
  for($m=1;$m<=10080;$m+=5){$t=$now->modify("+$m minutes");$matches=[];
   foreach(self::rules((int)$display['id']) as $i=>$r)if(self::active($r,$t)){$r['_i']=$i;$matches[]=$r;}
   usort($matches,fn($a,$b)=>(int)$b['priority']<=>(int)$a['priority']?:$a['_i']<=>$b['_i']);
   $id=$matches?(string)$matches[0]['template_id']:(string)($display['template_id']??'');
   if($id!==$current)return $t->format('d/m/Y H:i');
  } return '—';
 }
}
