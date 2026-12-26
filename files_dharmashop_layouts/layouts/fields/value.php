<?php
\defined('_JEXEC') or die;

use Dharma\Component\DharmaShop\Administrator\Image\ImageUrl;

use Joomla\CMS\Filter\InputFilter;

$field = $displayData['field'];
if ($field->type === 'color') {
    echo (new \Joomla\CMS\Layout\FileLayout('components.dharmashop.fields.color', null, ['component'=>'none','client'=>0]))->render($displayData);
    return;
}
if ($field->type === 'files') {
    echo (new \Joomla\CMS\Layout\FileLayout('components.dharmashop.fields.files', null, ['component'=>'none','client'=>0]))->render($displayData);
    return;
}
if ($field->type === 'gallery') {
    echo (new \Joomla\CMS\Layout\FileLayout('components.dharmashop.fields.gallery', null, ['component'=>'none','client'=>0]))->render($displayData);
    return;
}
if ($field->type === 'video') {
    echo (new \Joomla\CMS\Layout\FileLayout('components.dharmashop.fields.video', null, ['component'=>'none','client'=>0]))->render($displayData);
    return;
}
$values = (array) $field->values;
$format = (string) $field->format;
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$filter = new InputFilter(
    ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'a', 'span', 'div', 'h2', 'h3', 'h4', 'h5', 'blockquote', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption', 'colgroup', 'col'],
    ['href', 'title', 'class', 'colspan', 'rowspan', 'scope']
);
$text = static fn (object $value): string => !empty($value->html)
    ? $filter->clean((string) $value->text, 'HTML') : $escape($value->text);
?>
<?php if ($format === 'list') : ?>
    <ul class="ps-3 mb-0">
        <?php foreach ($values as $value) : ?><li><?php echo $text($value); ?></li><?php endforeach; ?>
    </ul>
<?php elseif (in_array($format, ['image', 'image_title'], true)) : ?>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <?php foreach ($values as $value) : ?>
            <?php $label = trim(strip_tags((string) $value->text)); if (!empty($value->html)) { $label = html_entity_decode($label, ENT_QUOTES | ENT_HTML5, 'UTF-8'); } ?>
            <span class="d-inline-flex align-items-center gap-1">
                <?php if ($value->image !== '') : ?>
                    <img class="rounded object-fit-contain" src="<?php echo $escape(ImageUrl::resolve($value->image, 'field.option')); ?>" width="48" height="48" alt="<?php echo $format === 'image' ? $escape($label) : ''; ?>" title="<?php echo $escape($label); ?>" loading="lazy" decoding="async">
                <?php endif; ?>
                <?php if ($format === 'image_title' || $value->image === '') : ?>
                    <span><?php echo $escape($label); ?></span>
                <?php endif; ?>
            </span>
        <?php endforeach; ?>
    </div>
<?php else : ?>
    <?php foreach ($values as $index => $value) : ?><?php echo $index > 0 ? ', ' : ''; ?><?php echo $text($value); ?><?php endforeach; ?>
<?php endif; ?>
