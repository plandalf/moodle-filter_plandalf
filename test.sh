#!/bin/sh
set -eu
cd "$(dirname "$0")"
for file in *.php classes/*.php classes/privacy/*.php db/*.php lang/en/*.php; do
    php -l "$file"
done
if [ -x .sandbox/tools/vendor/bin/phpcs ]; then
    .sandbox/tools/vendor/bin/phpcs --standard=moodle *.php classes db lang
fi
: "${MOODLE_ROOT:=$PWD/.sandbox/moodle}"
export MOODLE_ROOT
php -d max_input_vars=5000 <<'PHP'
<?php
define('CLI_SCRIPT', true);
require getenv('MOODLE_ROOT') . '/config.php';
require_once $CFG->libdir . '/adminlib.php';
use filter_plandalf\output;
function check($value, $message) {
    if (!$value) {
        throw new Exception($message);
    }
}
$PAGE->set_url('/');
$PAGE->set_course($SITE);
$PAGE->set_pagelayout('frontpage');
$PAGE->set_pagetype('site-index');
$PAGE->blocks->load_blocks();
$host = new admin_setting_configtext('filter_plandalf/host', 'Host', '', output::DEFAULT_HOST, output::HOST);
foreach (['admin.plandalf.dev', 'a-b.shop.plandalf.dev'] as $value) {
    check($host->validate($value) === true, $value);
}
foreach (['', 'plandalf.dev', '-a.plandalf.dev', 'a..plandalf.dev', 'shop.plandalf.dev.evil', 'evil@shop.plandalf.dev',
        'https://admin.plandalf.dev', 'a.plandalf.dev:8080', 'x.plandalf.dev/path'] as $value) {
    check($host->validate($value) !== true, $value);
}
$CFG->forced_plugin_settings['filter_plandalf'] = ['sitewide'=>'1','mode'=>'test','host'=>'bad.example.org'];
$hook = new \core\hook\output\before_footer_html_generation($OUTPUT);
output::footer($hook);
check($hook->get_output() === '', 'Unsafe host');
$CFG->forced_plugin_settings['filter_plandalf']['host'] = 'shop.plandalf.dev';
output::footer($hook);
output::footer($hook);
check(substr_count($hook->get_output(), 'https://shop.plandalf.dev/js/plandalf-sdk.js') === 1, 'Sitewide loading');
$filter = new \filter_plandalf\text_filter(context_system::instance(), []);
$tag = '{plandalf-embed slug="course"}';
foreach (['pre','code','script','style','textarea'] as $name) {
    $raw = "<$name title='>'>$tag</$name>";
    check($filter->filter($raw) === $raw, $raw);
}
foreach (["<pre><code>$tag</code>$tag</pre>", "<a title='> $tag'>link</a>", "<!-- $tag -->",
    '{plandalf-bad slug="abc"}','{plandalf-checkout label="Hi"}','{plandalf-timer slug="x" frame="modal"}',
    '{plandalf-embed slug="x" mode="bad"}','{plandalf-embed slug="x" label="no"}','{plandalf-embed slug="x" slug="y"}',
    '{plandalf-embed slug=x}', '{plandalf-checkout slug="x" onclick="do()"}','{plandalf-embed slug="x"junk}'] as $raw) {
    check($filter->filter($raw) === $raw, $raw);
}
$expected = '<div data-plandalf-mount="course" data-plandalf-mode="test"></div>';
foreach ([$tag, "<p>$tag</p>", '{plandalf-embed&nbsp;slug=&quot;course&quot;}', '{plandalf-embed slug=“course”}',
    '{plan<span class="x">dalf-embed</span> slug=‘course’}'] as $raw) {
    check($filter->filter($raw) === $expected, $raw);
}
check($filter->filter($expected) === $expected, 'Already formatted');
foreach (['modal','bottom','slideout','fullscreen'] as $frame) {
    $html = $filter->filter('{plandalf-checkout slug="x" label="&lt;b&gt;&amp;" frame="'.$frame.'" size="large" timer="a" mode="live"}');
    foreach (['btn btn-primary', 'data-plandalf-mode="live"', 'data-plandalf-frame="'.$frame.'"',
        'data-plandalf-size="large"', 'data-plandalf-apply-promo="a"', '&lt;b&gt;&amp;'] as $part) {
        check(str_contains($html, $part), $html);
    }
}
foreach (['inline','bar','banner'] as $frame) {
    $html = $filter->filter('{plandalf-timer slug="launch" frame="'.$frame.'"}');
    check(str_contains($html, 'data-plandalf-promo="launch" data-plandalf-frame="'.$frame.'"'), $html);
}
$html = $filter->filter("{plandalf-checkout slug='x\" onclick=\"bad' size=\"\"}");
check(!str_contains($html, '" onclick=') && str_contains($html, '&quot;') && !str_contains($html,'plandalf-size'), $html);
foreach (['filtername','host','hostdesc','defaultmode','live','test','sitewide','sitewidedesc','buy'] as $key) {
    check(!str_contains(get_string($key,'filter_plandalf'),'[['), $key);
}
echo "Settings, tags, escaping and loader passed.\n";
PHP
node <<'JS'
const vm = require('node:vm'), assert = require('node:assert/strict');
for (const cached of [true,false]) {
    let callback;
    const document = {
        scripts: [], currentScript: {dataset:{host:'shop.plandalf.dev'}}, querySelector: () => cached,
        createElement: () => ({}), head: {appendChild: s => document.scripts.push(s)}
    };
    class MutationObserver { constructor(fn){callback=fn;} observe(){} disconnect(){} }
    vm.runInNewContext(require('node:fs').readFileSync('watch.js','utf8'), {document,MutationObserver});
    assert.equal(document.scripts.length, Number(cached));
    for (let i=0; i<2; i++) callback([{addedNodes:[{nodeType:1,matches:()=>false,querySelector:()=>true}]}]);
    assert.deepEqual(document.scripts, [{src:'https://shop.plandalf.dev/js/plandalf-sdk.js',async:true}]);
}
console.log('Cached and delayed markup loader simulations passed.');
JS
if [ -d .sandbox/moodle ] && [ "$MOODLE_ROOT" = "$PWD/.sandbox/moodle" ]; then
    base=http://127.0.0.1:18762
    jar=$(mktemp)
    trap 'rm -f "$jar"' EXIT
    curl -fsS "$base/login/index.php" > .sandbox/login
    grep -q 'id="page-login-index"' .sandbox/login
    if grep -q 'plandalf-sdk.js' .sandbox/login; then exit 1; fi
    for route in course/view enrol/index; do
        page=.sandbox/${route%/*}
        curl -fsSL -c "$jar" -b "$jar" "$base/$route.php?id=2" > "$page"
        grep -q 'data-plandalf-present="course"' "$page"
        grep -q 'data-plandalf-mount="course"' "$page"
        grep -q 'data-plandalf-promo="launch"' "$page"
        grep -q 'src="https://admin.plandalf.dev/js/plandalf-sdk.js" async="async"' "$page"
        test "$(grep -o 'plandalf-sdk.js' "$page" | wc -l)" -eq 1
    done
    echo "Guest course, enrolment and login pages passed."
fi
