<?php defined('ABSPATH')||exit; ?>
<div class="wrap hmd-gallery-admin hmd-gallery-ui">
<div class="hmdg-header"><div><span>HMDisplay · Contenido</span><h1>Galerías</h1><p>Colecciones de imágenes reutilizables para carruseles y Templates.</p></div><a class="button button-primary" href="<?php echo esc_url(\HMD\Modules\Galleries\GalleryAdmin::url(['view'=>'new'])); ?>">+ Nueva galería</a></div>
<?php if(($_GET['hmd_notice']??'')==='deleted'):?><div class="notice notice-success is-dismissible"><p>Galería eliminada.</p></div><?php endif;?>
<?php if(!$galleries):?><div class="hmdg-card hmdg-empty"><h2>Aún no hay galerías</h2><p>Crea una colección y selecciona imágenes de la Biblioteca de medios.</p><a class="button button-primary" href="<?php echo esc_url(\HMD\Modules\Galleries\GalleryAdmin::url(['view'=>'new'])); ?>">Crear galería</a></div>
<?php else:?><div class="hmdg-gallery-cards">
<?php foreach($galleries as $g):$ids=array_map('absint',$g['attachment_ids']??[]);$thumbs=array_slice($ids,0,4);$duration=max(2,absint($g['default_duration']??10));?>
<article class="hmdg-gallery-card"><div class="hmdg-card-preview <?php echo !$thumbs?'is-empty':'';?>">
<?php if($thumbs):foreach($thumbs as $tid):$u=wp_get_attachment_image_url($tid,'medium');if($u):?><img src="<?php echo esc_url($u);?>" alt=""><?php endif;endforeach;else:?><span>Sin imágenes</span><?php endif;?>
</div><div class="hmdg-card-body"><span class="hmdg-card-kicker">GALERÍA</span><h2><?php echo esc_html($g['name']);?></h2><div class="hmdg-card-stats"><span><strong><?php echo count($ids);?></strong> imágenes</span><span><strong><?php echo $duration;?> s</strong> duración general</span></div><small>Actualizada <?php echo esc_html($g['updated_at']??'—');?></small></div>
<div class="hmdg-card-actions"><a class="button button-primary" href="<?php echo esc_url(\HMD\Modules\Galleries\GalleryAdmin::url(['view'=>'edit','gallery_id'=>$g['id']]));?>">Editar galería</a><a class="button-link-delete" onclick="return confirm('¿Eliminar esta galería? Las imágenes seguirán en la Biblioteca de medios.');" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=hmd_gallery_delete&gallery_id='.rawurlencode($g['id'])),'hmd_gallery_delete'));?>">Eliminar</a></div></article>
<?php endforeach;?></div><?php endif;?></div>
