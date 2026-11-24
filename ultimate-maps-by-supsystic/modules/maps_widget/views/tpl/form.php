<?php
if (empty($this->data['width'])) {
  $this->data['width'] = '100%';
}
if (empty($this->data['img_width'])) {
  $this->data['img_width'] = 175;
}
if (empty($this->data['img_height'])) {
  $this->data['img_height'] = 175;
}
?>
<div class="umsWidgetRow umsMapRow">
    <div class="umsWidgetRowCell umsFirstCell">
        <label for="<?php echo esc_attr($this->widget->get_field_id('id')); ?>"><?php esc_html_e('Select map', UMS_LANG_CODE); ?>:</label>
    </div>
    <div class="umsWidgetRowCell umsLastCell">
        <?php echo htmlUms::selectbox($this->widget->get_field_name('id'), [
          'attrs' => 'id="' . esc_attr($this->widget->get_field_id('id')) . '"',
          'value' => isset($this->data['id']) ? esc_attr($this->data['id']) : 0,
          'options' => $this->mapsOpts,
        ]); ?>
        <?php if (count($this->mapsOpts) < 2 && current_user_can(frameUms::_()->getModule('adminmenu')->getMainCap())) { ?>
            <a href="<?php echo esc_url(frameUms::_()->getModule('options')->getTabUrl('maps_add_new')); ?>" target="_blank"><?php esc_html_e('Create a map in Ultimate Maps', UMS_LANG_CODE); ?></a>
        <?php } ?>
    </div>
</div>
<div class="umsWidgetRow">
    <div class="umsWidgetRowCell umsFirstCell">
        <label for="<?php echo esc_attr($this->widget->get_field_id('width')); ?>"><?php esc_html_e('Widget Map width', UMS_LANG_CODE); ?>:</label>
    </div>
    <div class="umsWidgetRowCell umsLastCell">
        <?php echo htmlUms::text($this->widget->get_field_name('width'), [
          'attrs' => 'id="' . esc_attr($this->widget->get_field_id('width')) . '"',
          'value' => isset($this->data['width']) ? esc_attr($this->data['width']) : '100%',
        ]); ?>
        <i class="supsystic-info"><?php esc_html_e('in % or px, for example, 100% or 200px', UMS_LANG_CODE); ?></i>
    </div>
</div>
<div class="umsWidgetRow">
    <div class="umsWidgetRowCell umsFirstCell">
        <label for="<?php echo esc_attr($this->widget->get_field_id('height')); ?>"><?php esc_html_e('Widget Map height', UMS_LANG_CODE); ?>:</label>
    </div>
    <div class="umsWidgetRowCell umsLastCell">
        <?php echo htmlUms::text($this->widget->get_field_name('height'), [
          'attrs' => 'id="' . esc_attr($this->widget->get_field_id('height')) . '"',
          'value' => isset($this->data['height']) ? esc_attr($this->data['height']) : '',
        ]); ?>
        <i class="supsystic-info"><?php esc_html_e('in px, for example, 200 or 400', UMS_LANG_CODE); ?></i>
    </div>
</div>
<div class="umsWidgetRow">
    <div class="umsWidgetRowCell umsFirstCell">
        <label for="<?php echo esc_attr($this->widget->get_field_id('align')); ?>"><?php esc_html_e('Alignment', UMS_LANG_CODE); ?>:</label>
    </div>
    <div class="umsWidgetRowCell umsLastCell">
        <?php echo htmlUms::selectbox($this->widget->get_field_name('align'), [
          'attrs' => 'id="' . esc_attr($this->widget->get_field_id('align')) . '"',
          'value' => isset($this->data['align']) ? esc_attr($this->data['align']) : '',
          'options' => [
            '' => esc_html__('Default', UMS_LANG_CODE),
            'left' => esc_html__('Left', UMS_LANG_CODE),
            'center' => esc_html__('Center', UMS_LANG_CODE),
            'right' => esc_html__('Right', UMS_LANG_CODE),
            'none' => esc_html__('None', UMS_LANG_CODE),
          ],
        ]); ?>
    </div>
</div>
<div class="umsWidgetRow">
    <div class="umsWidgetRowCell umsFirstCell">
        <label for="<?php echo esc_attr($this->widget->get_field_id('map_center')); ?>"><?php esc_html_e('Map Center', UMS_LANG_CODE); ?>:</label>
    </div>
    <div class="umsWidgetRowCell umsLastCell">
        <?php echo htmlUms::text($this->widget->get_field_name('map_center'), [
          'attrs' => 'id="' . esc_attr($this->widget->get_field_id('map_center')) . '"',
          'value' => isset($this->data['map_center']) ? esc_attr($this->data['map_center']) : '',
        ]); ?>
        <i class="supsystic-info"><?php esc_html_e('Set coords, separated by semicolons or marker id', UMS_LANG_CODE); ?></i>
    </div>
</div>
<div class="umsWidgetRow">
    <div class="umsWidgetRowCell umsFirstCell">
        <label for="<?php echo esc_attr($this->widget->get_field_id('zoom')); ?>"><?php esc_html_e('Map Zoom', UMS_LANG_CODE); ?>:</label>
    </div>
    <div class="umsWidgetRowCell umsLastCell">
        <?php echo htmlUms::text($this->widget->get_field_name('zoom'), [
          'attrs' => 'id="' . esc_attr($this->widget->get_field_id('zoom')) . '"',
          'value' => isset($this->data['zoom']) ? esc_attr($this->data['zoom']) : '',
        ]); ?>
        <i class="supsystic-info"><?php esc_html_e('Set zoom level from 1 to 21', UMS_LANG_CODE); ?></i>
    </div>
</div>
<?php /* "Display as image" is gone: it worked only with the retired Google static map images and showed the live map anyway */ ?>
