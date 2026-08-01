<?php defined('ABSPATH') || exit;
$notice=sanitize_key($_GET['hmd_notice']??'');
$messages=['saved'=>'Template guardado.','duplicated'=>'Template duplicado. La copia queda inactiva hasta que decidas activarla.','status'=>'Estado del template actualizado.','deleted'=>'Template eliminado.','error'=>'No se pudo completar la operación.'];
?>
<div class="wrap hmd-admin hmd-template-ui">
 <div class="hmd-header"><div><span class="hmd-eyebrow">HMDisplay · Diseño</span><h1>Templates</h1><p>Diseños reutilizables para Displays de sala y tótems.</p></div><a class="hmd-button hmd-button-primary" href="<?php echo esc_url(\HMD\Modules\Templates\TemplateAdmin::url('hmd-templates',['view'=>'new'])); ?>">+ Nuevo template</a></div>
 <?php if(isset($messages[$notice])): ?><div class="notice <?php echo $notice==='error'?'notice-error':'notice-success'; ?> is-dismissible"><p><?php echo esc_html($messages[$notice]); ?></p></div><?php endif; ?>
 <?php if(!$templates): ?><div class="hmd-card hmd-empty-state"><h2>Crea tu primer template</h2><p>Define la orientación y después construye el contenido en el Designer.</p><a class="hmd-button hmd-button-primary" href="<?php echo esc_url(\HMD\Modules\Templates\TemplateAdmin::url('hmd-templates',['view'=>'new'])); ?>">Crear template</a></div><?php else: ?>
 <div class="hmd-template-grid">
 <?php foreach($templates as $template): $id=(string)$template['id'];$active=($template['status']??'inactive')==='active';$portrait=($template['orientation']??'landscape')==='portrait'; ?>
 <article class="hmd-template-card">
   <div class="hmd-template-card-top"><div class="hmd-template-format-preview <?php echo $portrait?'is-portrait':'is-landscape'; ?>"><span><?php echo $portrait?'1080 × 1920':'1920 × 1080'; ?></span></div><span class="hmd-status <?php echo $active?'is-active':'is-inactive'; ?>"><?php echo $active?'Activo':'Inactivo'; ?></span></div>
   <div class="hmd-template-card-body"><span class="hmd-template-type"><?php echo $portrait?'VERTICAL':'HORIZONTAL'; ?></span><h2><?php echo esc_html($template['name']); ?></h2><p><?php echo esc_html(($template['width']??1920).' × '.($template['height']??1080)); ?> · Actualizado <?php echo esc_html($template['updated_at']??'—'); ?></p></div>
   <div class="hmd-template-card-actions"><a class="hmd-button hmd-button-primary" href="<?php echo esc_url(\HMD\Modules\Templates\TemplateAdmin::url('hmd-template-designer',['template_id'=>$id])); ?>">Abrir Designer</a><a class="hmd-button" href="<?php echo esc_url(\HMD\Modules\Templates\TemplateAdmin::url('hmd-template-preview',['template_id'=>$id])); ?>">Preview</a><a href="<?php echo esc_url(\HMD\Modules\Templates\TemplateAdmin::url('hmd-templates',['view'=>'edit','template_id'=>$id])); ?>">Configurar</a></div>
   <div class="hmd-template-card-more"><a href="<?php echo esc_url(wp_nonce_url(add_query_arg(['action'=>'hmd_template_duplicate','template_id'=>$id],admin_url('admin-post.php')),'hmd_template_duplicate')); ?>">Duplicar</a><a href="<?php echo esc_url(wp_nonce_url(add_query_arg(['action'=>'hmd_template_toggle','template_id'=>$id],admin_url('admin-post.php')),'hmd_template_toggle')); ?>"><?php echo $active?'Desactivar':'Activar'; ?></a><a class="hmd-action-danger" onclick="return confirm('¿Eliminar definitivamente este template?');" href="<?php echo esc_url(wp_nonce_url(add_query_arg(['action'=>'hmd_template_delete','template_id'=>$id],admin_url('admin-post.php')),'hmd_template_delete')); ?>">Eliminar</a></div>
 </article>
 <?php endforeach; ?>
 </div><?php endif; ?>
</div>
