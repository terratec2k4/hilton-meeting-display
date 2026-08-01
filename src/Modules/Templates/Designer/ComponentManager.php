<?php
namespace HMD\Modules\Templates\Designer;
defined('ABSPATH') || exit;
final class ComponentManager {
    private const TYPES=['text','image','logo','hotel_logo','company_logo','clock','date','weather','dynamic_gallery','meeting_name','meeting_company','meeting_room','meeting_start','meeting_end','meeting_schedule','meeting_block','meeting_directory','shape','display_room','video'];
    public static function sanitize(array $c,int $cw,int $ch): ?array {
        $type=sanitize_key((string)($c['type']??'')); if(!in_array($type,self::TYPES,true))return null;
        $w=max(40,min($cw,absint($c['width']??420))); $h=max(30,min($ch,absint($c['height']??120)));
        $x=max(0,min(max(0,$cw-$w),(int)($c['x']??80))); $y=max(0,min(max(0,$ch-$h),(int)($c['y']??80)));
        $p=is_array($c['properties']??null)?$c['properties']:[];
        $legacyDate=(string)($p['dateFormat']??'dmy_slash'); if(in_array($legacyDate,['numeric','long','weekday'],true))$legacyDate='dmy_slash';
        $align=function($v,$default='left'){return in_array($v,['left','center','right'],true)?$v:$default;};
        $hex=function($v,$default){return sanitize_hex_color((string)$v)?:$default;};
        $props=[
            'text'=>sanitize_text_field((string)($p['text']??self::defaultText($type))), 'src'=>esc_url_raw((string)($p['src']??'')), 'attachmentId'=>absint($p['attachmentId']??0),
            'fontSize'=>max(8,min(240,absint($p['fontSize']??self::defaultFont($type)))), 'fontFamily'=>in_array(($p['fontFamily']??'hilton_sans'),['hilton_sans','hilton_serif'],true)?$p['fontFamily']:'hilton_sans', 'color'=>$hex($p['color']??'#FFFFFF','#FFFFFF'),
            'align'=>$align($p['align']??'left'), 'zIndex'=>max(0,min(999,absint($p['zIndex']??10))),
            'textOpacity'=>max(0,min(100,absint($p['textOpacity']??100))), 'videoSrc'=>esc_url_raw((string)($p['videoSrc']??'')), 'videoAttachmentId'=>absint($p['videoAttachmentId']??0), 'videoAutoplay'=>array_key_exists('videoAutoplay',$p)?!empty($p['videoAutoplay']):true, 'videoLoop'=>array_key_exists('videoLoop',$p)?!empty($p['videoLoop']):true, 'videoMuted'=>array_key_exists('videoMuted',$p)?!empty($p['videoMuted']):true, 'videoFit'=>in_array(($p['videoFit']??'cover'),['cover','contain','fill'],true)?$p['videoFit']:'cover', 'videoPosition'=>in_array(($p['videoPosition']??'center'),['center','top','bottom','left','right'],true)?$p['videoPosition']:'center', 'videoRadius'=>max(0,min(300,absint($p['videoRadius']??0))), 'videoOpacity'=>max(0,min(100,absint($p['videoOpacity']??100))),
            'fontWeight'=>in_array((string)($p['fontWeight']??'400'),['300','400','500','600','700','800','900'],true)?(string)$p['fontWeight']:'400',
            'fontStyle'=>in_array(($p['fontStyle']??'normal'),['normal','italic'],true)?$p['fontStyle']:'normal',
            'textTransform'=>in_array(($p['textTransform']??'none'),['none','uppercase','lowercase','capitalize'],true)?$p['textTransform']:'none',
            'lineHeight'=>max(70,min(250,absint($p['lineHeight']??110))),
            'letterSpacing'=>max(-20,min(100,(int)($p['letterSpacing']??0))),
            'backgroundColor'=>$hex($p['backgroundColor']??'#000000','#000000'), 'backgroundOpacity'=>max(0,min(100,absint($p['backgroundOpacity']??0))),
            'padding'=>max(0,min(200,absint($p['padding']??4))), 'borderRadius'=>max(0,min(300,absint($p['borderRadius']??0))),
            'textBorderColor'=>$hex($p['textBorderColor']??'#FFFFFF','#FFFFFF'), 'textBorderWidth'=>max(0,min(50,absint($p['textBorderWidth']??0))),
            'shadowColor'=>$hex($p['shadowColor']??'#000000','#000000'), 'shadowOpacity'=>max(0,min(100,absint($p['shadowOpacity']??0))),
            'shadowX'=>max(-100,min(100,(int)($p['shadowX']??0))), 'shadowY'=>max(-100,min(100,(int)($p['shadowY']??2))), 'shadowBlur'=>max(0,min(100,absint($p['shadowBlur']??6))),
            'textShadow'=>in_array(($p['textShadow']??'none'),['none','soft','strong'],true)?$p['textShadow']:'none',
            'clockFormat'=>in_array(($p['clockFormat']??'24'),['24','12'],true)?$p['clockFormat']:'24', 'showSeconds'=>!empty($p['showSeconds']),
            'dateFormat'=>in_array($legacyDate,['dmy_slash','dmy_dot','dmy_dash','dmy_short'],true)?$legacyDate:'dmy_slash',
            'galleryId'=>sanitize_text_field((string)($p['galleryId']??'')), 'overrideGalleryDuration'=>!empty($p['overrideGalleryDuration']), 'interval'=>max(2,min(3600,absint($p['interval']??10))),
            'transition'=>in_array(($p['transition']??'fade'),['fade','none'],true)?$p['transition']:'fade', 'transitionDuration'=>max(0,min(10000,absint($p['transitionDuration']??1000))),
            'order'=>in_array(($p['order']??'sequential'),['sequential','random'],true)?$p['order']:'sequential', 'fit'=>in_array(($p['fit']??'cover'),['cover','contain','fill'],true)?$p['fit']:'cover', 'galleryPosition'=>in_array(($p['galleryPosition']??'center'),['center','top','bottom','left','right'],true)?$p['galleryPosition']:'center', 'galleryRadius'=>max(0,min(300,absint($p['galleryRadius']??0))), 'galleryOpacity'=>max(0,min(100,absint($p['galleryOpacity']??100))), 'galleryOverlayColor'=>$hex($p['galleryOverlayColor']??'#000000','#000000'), 'galleryOverlayOpacity'=>max(0,min(100,absint($p['galleryOverlayOpacity']??0))),
            'showWeatherIcon'=>array_key_exists('showWeatherIcon',$p)?!empty($p['showWeatherIcon']):true, 'showTemperature'=>array_key_exists('showTemperature',$p)?!empty($p['showTemperature']):true, 'showMinMax'=>!empty($p['showMinMax']),
            'shapeKind'=>in_array(($p['shapeKind']??'rectangle'),['rectangle','rounded','ellipse','line'],true)?$p['shapeKind']:'rectangle', 'fillColor'=>$hex($p['fillColor']??'#002F61','#002F61'), 'fillOpacity'=>max(0,min(100,absint($p['fillOpacity']??100))), 'borderColor'=>$hex($p['borderColor']??'#FFFFFF','#FFFFFF'), 'borderWidth'=>max(0,min(100,absint($p['borderWidth']??0))), 'rotation'=>max(-360,min(360,(int)($p['rotation']??0))), 'groupId'=>sanitize_key((string)($p['groupId']??'')),
            'showMeetingName'=>array_key_exists('showMeetingName',$p)?!empty($p['showMeetingName']):true, 'showMeetingCompany'=>array_key_exists('showMeetingCompany',$p)?!empty($p['showMeetingCompany']):true, 'showMeetingRoom'=>array_key_exists('showMeetingRoom',$p)?!empty($p['showMeetingRoom']):true, 'showMeetingSchedule'=>array_key_exists('showMeetingSchedule',$p)?!empty($p['showMeetingSchedule']):true,
        ];
        if($type==='meeting_directory'){
            $props=array_merge($props,[
                'showDirectoryLogo'=>array_key_exists('showDirectoryLogo',$p)?!empty($p['showDirectoryLogo']):true,
                'showDirectoryName'=>array_key_exists('showDirectoryName',$p)?!empty($p['showDirectoryName']):true,
                'showDirectoryRoom'=>array_key_exists('showDirectoryRoom',$p)?!empty($p['showDirectoryRoom']):true,
                'showDirectorySchedule'=>array_key_exists('showDirectorySchedule',$p)?!empty($p['showDirectorySchedule']):true,
                'showDirectoryStatus'=>!empty($p['showDirectoryStatus']), 'directorySort'=>in_array(($p['directorySort']??'time'),['time','room','name'],true)?$p['directorySort']:'time', 'directoryStatusSize'=>max(12,min(100,absint($p['directoryStatusSize']??24))), 'directoryStatusActiveColor'=>$hex($p['directoryStatusActiveColor']??'#FFFFFF','#FFFFFF'), 'directoryStatusNextColor'=>$hex($p['directoryStatusNextColor']??'#FFFFFF','#FFFFFF'),
                'directoryLimit'=>max(1,min(50,absint($p['directoryLimit']??20))),
                'directoryDuration'=>max(5,min(3600,absint($p['directoryDuration']??45))),
                'directoryPerPage'=>max(1,min(20,absint($p['directoryPerPage']??6))),
                'directoryPageDuration'=>max(2,min(300,absint($p['directoryPageDuration']??8))),
                'directoryLogoSize'=>max(40,min(400,absint($p['directoryLogoSize']??$p['logoSize']??120))),
                'directoryNameSize'=>max(16,min(160,absint($p['directoryNameSize']??$p['nameSize']??$p['fontSize']??52))),
                'directoryRoomSize'=>max(16,min(120,absint($p['directoryRoomSize']??$p['roomSize']??38))),
                'directoryScheduleSize'=>max(16,min(120,absint($p['directoryScheduleSize']??$p['scheduleSize']??38))),
                'directoryRowHeight'=>max(60,min(300,absint($p['directoryRowHeight']??$p['rowHeight']??130))),
                'directoryRowGap'=>max(0,min(100,absint($p['directoryRowGap']??$p['rowGap']??18))),
                'directoryColumnGap'=>max(0,min(100,absint($p['directoryColumnGap']??$p['columnGap']??24))),
                'directoryTextColor'=>$hex($p['directoryTextColor']??$p['textColor']??$p['color']??'#FFFFFF','#FFFFFF'),
                'directorySeparatorColor'=>$hex($p['directorySeparatorColor']??$p['separatorColor']??'#686B8C','#686B8C'),
                'directorySeparator'=>array_key_exists('directorySeparator',$p)?!empty($p['directorySeparator']):(array_key_exists('separator',$p)?!empty($p['separator']):true),
                'directoryNameAlign'=>$align($p['directoryNameAlign']??$p['nameAlign']??$p['align']??'left'),
                'directoryRoomAlign'=>$align($p['directoryRoomAlign']??$p['roomAlign']??'left'),
                'directoryScheduleAlign'=>$align($p['directoryScheduleAlign']??$p['scheduleAlign']??'right','right'),
            ]);
        }
        return ['id'=>sanitize_key((string)($c['id']??''))?:'cmp_'.wp_generate_password(10,false,false),'type'=>$type,'x'=>$x,'y'=>$y,'width'=>$w,'height'=>$h,'properties'=>$props];
    }
    private static function defaultText(string $type): string { return ['text'=>'Nuevo texto','image'=>'Imagen','logo'=>'Logo','hotel_logo'=>'Logo Hotel','company_logo'=>'Logo Empresa','clock'=>'21:00','date'=>'27/07/2026','weather'=>'24°','dynamic_gallery'=>'Galería dinámica','meeting_name'=>'ANNUAL CONFERENCE','meeting_company'=>'MICROSOFT','meeting_room'=>'PRIORAT','meeting_start'=>'09:00','meeting_end'=>'17:00','meeting_schedule'=>'09:00 — 17:00','meeting_block'=>'Reunión completa','meeting_directory'=>'Directorio de reuniones','shape'=>'Forma','display_room'=>'Sala del Display'][$type]??''; }
    private static function defaultFont(string $type): int { return in_array($type,['clock','date','weather','meeting_name','meeting_company','meeting_room','meeting_start','meeting_end','meeting_schedule','meeting_block','meeting_directory'],true)?54:48; }
}
