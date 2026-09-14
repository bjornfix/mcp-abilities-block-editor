<?php
/** Public ability callbacks with in-memory WordPress serialization fixtures. */
declare(strict_types=1);
define('ABSPATH', __DIR__ . '/');
class WP_Error {
 public function __construct(public string $code, public string $message, public mixed $data = null) {}
 public function get_error_code() { return $this->code; }
 public function get_error_message() { return $this->message; }
 public function get_error_data() { return $this->data; }
}
function is_wp_error($value) { return $value instanceof WP_Error; }
function add_action(...$args) {}
function add_filter(...$args) {}
function did_action($name) { return 0; }
function doing_action($name) { return true; }
function wp_register_ability($name, $args) { $GLOBALS['abilities'][$name] = $args; }
function wp_strip_all_tags($value) { return strip_tags($value); }
function sanitize_key($value) { return preg_replace('/[^a-z0-9_-]/', '', strtolower($value)); }
function apply_filters($name, $value, ...$args) { return $value; }
function esc_attr($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function parse_blocks($content) { return array(); }
function do_blocks($content) { return $content; }
function has_blocks($content) { return str_contains($content, '<!-- wp:'); }
if (!function_exists('mb_strlen')) { function mb_strlen($content) { return strlen($content); } }
// The fixture follows WordPress child-slot serialization; it does not repair slots.
function serialize_blocks($blocks) {
 $result = '';
 foreach ($blocks as $block) {
  $inside = ''; $index = 0;
  foreach ($block['innerContent'] as $chunk) {
   if (is_string($chunk)) { $inside .= $chunk; }
   else {
    if (!isset($block['innerBlocks'][$index])) throw new RuntimeException('Dangling child slot');
    $inside .= serialize_blocks(array($block['innerBlocks'][$index++]));
   }
  }
  if ($index !== count($block['innerBlocks'])) throw new RuntimeException('Child omitted by serialization');
  $name = str_replace('core/', '', (string) $block['blockName']);
  $result .= '<!-- wp:' . $name . ' ' . json_encode($block['attrs']) . ' -->' . $inside . '<!-- /wp:' . $name . ' -->';
 }
 return $result;
}
require dirname(__DIR__) . '/mcp-abilities-block-editor.php';
mcp_abilities_gutenberg_register_abilities();
function ability($name, $input) { return $GLOBALS['abilities']['gutenberg/' . $name]['execute_callback']($input); }
function leaf($text, $name = 'core/paragraph', $tag = 'p') {
 $html = '<' . $tag . ' class="test">' . $text . '</' . $tag . '>';
 return array('block_name' => $name, 'attrs' => array(), 'inner_blocks' => array(), 'inner_html' => $html, 'inner_content' => array($html));
}
function parent_block($children, $middle = '') {
 $chunks = array('<div class="wp-block-group">');
 foreach ($children as $i => $child) { if ($i && $middle) $chunks[] = $middle; $chunks[] = null; }
 $chunks[] = '</div>';
 return array('block_name' => 'core/group', 'attrs' => array(), 'inner_blocks' => $children, 'inner_html' => implode('', array_filter($chunks, 'is_string')), 'inner_content' => $chunks);
}
$base = array(parent_block(array(leaf('First'), leaf('Second')), '<aside>Keep this note</aside>'));
$tests = array(
 'invalid nested heading returns its validation error' => function() {
  $r = ability('normalize-heading-levels', array('blocks' => array(parent_block(array(leaf('Invalid', 'core/heading', 'p'))))));
  return !$r['success'] && str_contains(json_encode($r), 'mcp_gutenberg_invalid_heading_markup');
 },
 'wrap rejects attributes that need different saved HTML' => function() {
  $r = ability('transform-blocks', array('operation' => 'wrap-in-group', 'blocks' => array(leaf('Wrapped')), 'attrs' => array('tagName' => 'section')));
  return !$r['success'];
 },
 'wrap in group supplies the native HTML wrapper' => function() {
  $r = ability('transform-blocks', array('operation' => 'wrap-in-group', 'blocks' => array(leaf('Wrapped'))));
  return $r['success'] && str_contains($r['content'], '<div class="wp-block-group">') && strpos($r['content'], '>Wrapped<') < strpos($r['content'], '</div>');
 },
 'insert preserves every parent HTML fragment' => function() use ($base) {
  $r = ability('insert-inner-block', array('blocks' => $base, 'path' => array(0), 'position' => 1, 'block' => leaf('Inserted')));
  return $r['success'] && str_contains($r['content'], 'Keep this note') && count(array_filter($r['blocks'][0]['inner_content'], 'is_null')) === 3;
 },
 'duplicate preserves intervening HTML' => function() use ($base) {
  $r = ability('duplicate-block', array('blocks' => $base, 'path' => array(0, 0)));
  return $r['success'] && str_contains($r['content'], 'Keep this note') && substr_count($r['content'], '>First<') === 2;
 },
 'remove final child retains an empty parent' => function() {
  $r = ability('mutate-block-tree', array('operation' => 'remove-block', 'blocks' => array(parent_block(array(leaf('Only')))), 'path' => array(0, 0)));
  return $r['success'] && !str_contains($r['content'], 'Only') && str_contains($r['content'], '<div class="wp-block-group"></div>');
 },
 'move resolves destination before source removal' => function() {
  $r = ability('move-block', array('blocks' => array(leaf('Move me'), parent_block(array(leaf('Stay')))), 'from_path' => array(0), 'to_parent_path' => array(1), 'position' => 0));
  return $r['success'] && count($r['blocks']) === 1 && $r['blocks'][0]['inner_blocks'][0]['inner_html'] === leaf('Move me')['inner_html'];
 },
 'move into its own descendant is rejected' => function() {
  $r = ability('move-block', array('blocks' => array(parent_block(array(parent_block(array(leaf('Inside'))))), parent_block(array(leaf('Other')))), 'from_path' => array(0), 'to_parent_path' => array(0, 0)));
  return !$r['success'];
 },
 'heading level changes saved markup and preserves inline text' => function() {
  $r = ability('normalize-heading-levels', array('blocks' => array(leaf('First', 'core/heading', 'h2'), leaf('A <em>second</em> heading', 'core/heading', 'h2')), 'start_level' => 2));
  $h = $r['blocks'][1];
  return $r['success'] && $h['attrs']['level'] === 3 && $h['inner_html'] === '<h3 class="test">A <em>second</em> heading</h3>' && $h['inner_content'] === array($h['inner_html']) && str_contains($r['content'], $h['inner_html']);
 },
 'serializer rejects mismatched supplied child slots' => function() use ($base) {
  $bad = $base; $bad[0]['inner_blocks'][] = leaf('Not placed');
  $r = ability('serialize-blocks', array('blocks' => $bad));
  return !$r['success'];
 },
 'insert into an empty group stays inside its wrapper' => function() {
  $group = parent_block(array()); $group['inner_content'] = array($group['inner_html']);
  $r = ability('insert-inner-block', array('blocks' => array($group), 'path' => array(0), 'block' => leaf('Inside')));
  return $r['success'] && strpos($r['content'], '>Inside<') < strpos($r['content'], '</div>');
 },
);
$failed = 0;
foreach ($tests as $name => $test) {
 try { $passed = $test(); } catch (Throwable $error) { $passed = false; echo 'DETAIL ' . $error->getMessage() . "\n"; }
 echo ($passed ? 'PASS ' : 'FAIL ') . $name . "\n"; $failed += !$passed;
}
exit($failed ? 1 : 0);
