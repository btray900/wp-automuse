<?php

// Dependency-free behavioral harness. All state is in memory; no API/WordPress access.
define('ABSPATH', __DIR__ . '/');
define('AUTOMUSE_PLUGIN_DIR', dirname(__DIR__) . '/');
define('HOUR_IN_SECONDS', 3600);

class WP_Error
{
    private $messages = array();
    private $code;
    public function __construct($code, $message) { $this->code = $code; $this->add($code, $message); }
    public function add($code, $message) { $this->messages[] = $message; }
    public function get_error_code() { return $this->code; }
    public function get_error_message() { return $this->messages[0]; }
    public function get_error_messages() { return $this->messages; }
}

class Json_Response extends Exception
{
    public $success;
    public $data;
    public function __construct($success, $data) { $this->success = $success; $this->data = $data; }
}

class AUTOMUSE_API
{
    public function get($path) { $GLOBALS['api_calls'][] = array('GET', $path); return $GLOBALS['schedules']; }
    public function post($path, $data = array())
    {
        $GLOBALS['api_calls'][] = array('POST', $path, $data);
        if (substr($path, -9) === '/complete') {
            return $GLOBALS['completion'];
        }
        if ($path !== '/premium/generate-single-comment') {
            throw new Exception('Unexpected generation endpoint: ' . $path);
        }
        if ($GLOBALS['api_responses']) {
            return array_shift($GLOBALS['api_responses']);
        }
        return array('comment' => array(
            'username' => 'Generated Reader',
            'email' => 'reader@example.com',
            'wp_user_id' => 42,
            'comment_text' => 'Distinct generated response ' . count($GLOBALS['api_calls']),
        ));
    }
}

class Fake_WPDB
{
    public $options = 'wp_options';
    public function prepare($sql, ...$args) { return array($sql, $args); }
    public function query($prepared)
    {
        list($sql, $args) = $prepared;
        $name = $args[0];
        if (strpos($sql, 'DELETE FROM') === 0) {
            if (isset($GLOBALS['options'][$name]) && (int) $GLOBALS['options'][$name] < $args[1]) {
                unset($GLOBALS['options'][$name]);
                return 1;
            }
            return 0;
        }
        expect(strpos($sql, 'INSERT IGNORE INTO') === 0, 'Lock creation must use atomic insert, not upsert');
        if (array_key_exists($name, $GLOBALS['options'])) { return 0; }
        $GLOBALS['options'][$name] = $args[1];
        return 1;
    }
    public function delete($table, $where)
    {
        $name = $where['option_name'];
        if (isset($GLOBALS['options'][$name]) && (string) $GLOBALS['options'][$name] === $where['option_value']) {
            unset($GLOBALS['options'][$name]);
            return 1;
        }
        return 0;
    }
}
$wpdb = new Fake_WPDB();

function is_wp_error($value) { return $value instanceof WP_Error; }
function wp_rand($min, $max)
{
    $value = $GLOBALS['random'] ? array_shift($GLOBALS['random']) : $min;
    expect($value >= $min && $value <= $max, 'Random fixture must fit requested range');
    return $value;
}
function metadata_exists($type, $id, $key) { return isset($GLOBALS['post_meta'][$id]) && array_key_exists($key, $GLOBALS['post_meta'][$id]); }
function get_post_meta($id, $key, $single = false) { return $GLOBALS['post_meta'][$id][$key] ?? ''; }
function add_post_meta($id, $key, $value, $unique = false)
{
    if ($GLOBALS['fail_post_meta'] === $key || ($unique && metadata_exists('post', $id, $key))) { return false; }
    $GLOBALS['post_meta'][$id][$key] = $value;
    return 1;
}
function update_post_meta($id, $key, $value)
{
    if ($GLOBALS['fail_post_meta'] === $key) { return false; }
    $GLOBALS['post_meta'][$id][$key] = $value;
    return 1;
}
function get_post($id) { return $GLOBALS['posts'][$id] ?? null; }
function comments_open($id) { return get_post($id)->comment_status === 'open'; }
function get_posts($args)
{
    $GLOBALS['post_queries'][] = $args;
    $posts = array_filter($GLOBALS['posts'], function ($post) use ($args) {
        return $post->post_type === $args['post_type'] && $post->post_status === $args['post_status']
            && (!isset($args['comment_status']) || $post->comment_status === $args['comment_status']);
    });
    // Deterministic order deliberately keeps oldest posts first.
    $posts = array_values($posts);
    if ($args['posts_per_page'] > -1) { $posts = array_slice($posts, 0, $args['posts_per_page']); }
    return ($args['fields'] ?? '') === 'ids' ? array_column($posts, 'ID') : $posts;
}
function get_comments($args)
{
    $comments = array_filter($GLOBALS['comments'], function ($comment) use ($args) {
        return $comment->comment_post_ID === $args['post_id']
            && in_array($comment->status, $args['status'], true)
            && (!isset($args['meta_key']) || (string) ($GLOBALS['comment_meta'][$comment->comment_ID][$args['meta_key']] ?? '') === $args['meta_value']);
    });
    return !empty($args['count']) ? count($comments) : array_values($comments);
}
function wp_insert_comment($args)
{
    if ($GLOBALS['fail_insert']) { return false; }
    return save_comment($args['comment_post_ID'], $args['comment_content']);
}
function add_comment_meta($id, $key, $value, $unique = false)
{
    if ($GLOBALS['fail_comment_meta'] === $key) { return false; }
    $GLOBALS['comment_meta'][$id][$key] = $value;
    return 1;
}
function wp_delete_comment($id, $force) { unset($GLOBALS['comments'][$id], $GLOBALS['comment_meta'][$id]); return true; }
function get_option($name, $default = false) { return $GLOBALS['options'][$name] ?? $default; }
function add_option($name, $value, $deprecated = '', $autoload = true)
{
    if (array_key_exists($name, $GLOBALS['options'])) { return false; }
    $GLOBALS['options'][$name] = $value;
    return true;
}
function update_option($name, $value, $autoload = null) { $GLOBALS['options'][$name] = $value; return true; }
function wp_cache_delete($key, $group) { return true; }
function wp_strip_all_tags($value) { return strip_tags($value); }
function strip_shortcodes($value) { return $value; }
function current_time($type, $gmt = false) { return gmdate('Y-m-d H:i:s'); }
function is_email($email) { return filter_var($email, FILTER_VALIDATE_EMAIL); }
function add_action($hook, $callback) { $GLOBALS['hooks'][$hook][] = $callback; }
function add_filter($hook, $callback) { add_action($hook, $callback); }
function register_deactivation_hook($file, $callback) {}
function wp_next_scheduled($hook) { return false; }
function wp_schedule_event($time, $interval, $hook) { $GLOBALS['events'][] = $hook; }
function check_ajax_referer($action, $field) {}
function current_user_can($permission) { return true; }
function wp_send_json_error($data) { throw new Json_Response(false, $data); }
function wp_send_json_success($data) { throw new Json_Response(true, $data); }

require_once dirname(__DIR__) . '/includes/class-automuse-comments.php';
require_once dirname(__DIR__) . '/includes/class-automuse-scheduler.php';
require_once dirname(__DIR__) . '/admin/class-automuse-admin.php';

function expect($condition, $message)
{
    if (!$condition) { throw new Exception($message); }
}
function reset_state()
{
    foreach (array('posts', 'post_meta', 'comments', 'comment_meta', 'options', 'api_calls', 'api_responses', 'post_queries', 'random', 'events') as $key) {
        $GLOBALS[$key] = array();
    }
    $GLOBALS['schedules'] = array();
    $GLOBALS['completion'] = array('status' => 'success');
    $GLOBALS['fail_insert'] = false;
    $GLOBALS['fail_comment_meta'] = null;
    $GLOBALS['fail_post_meta'] = null;
    $GLOBALS['next_comment'] = 1;
    $_POST = array();
}
function article($id, $status = 'publish', $open = 'open', $cap = 3)
{
    $GLOBALS['posts'][$id] = (object) array(
        'ID' => $id, 'post_type' => 'post', 'post_status' => $status,
        'comment_status' => $open, 'post_content' => "Article {$id} introduction.\n\nSecond paragraph.",
    );
    if ($cap !== null) { $GLOBALS['post_meta'][$id][AUTOMUSE_Comments::CAP_META] = $cap; }
}
function save_comment($post_id, $text, $generated = false, $status = 'approve')
{
    $id = $GLOBALS['next_comment']++;
    $GLOBALS['comments'][$id] = (object) array('comment_ID' => $id, 'comment_post_ID' => $post_id, 'comment_content' => $text, 'status' => $status);
    if ($generated) { $GLOBALS['comment_meta'][$id]['automuse_generated'] = true; }
    return $id;
}
function due_schedule($id = 1, $count = 3)
{
    return array('id' => $id, 'is_active' => true, 'next_run' => gmdate('c', time() - 60), 'comments_per_run' => $count);
}
function generation_calls()
{
    return array_values(array_filter($GLOBALS['api_calls'], function ($call) { return $call[1] === '/premium/generate-single-comment'; }));
}
function ajax($method)
{
    try { (new AUTOMUSE_Admin())->$method(); } catch (Json_Response $response) { return $response; }
    throw new Exception('AJAX must send a response');
}

$tests = array();
$tests['weighted cap ranges persist and persistence errors are explicit'] = function () {
    $policy = new AUTOMUSE_Comments();
    foreach (array(array(1, 3), array(70, 5), array(71, 6), array(95, 10), array(96, 11), array(100, 15)) as $i => $case) {
        article($i + 1, 'publish', 'open', null);
        $GLOBALS['random'] = $case;
        expect($policy->get_cap($i + 1) === $case[1], 'Weighted bucket boundary');
        expect($policy->get_cap($i + 1) === $case[1] && !$GLOBALS['random'], 'Cap must not reroll');
    }
    article(20, 'publish', 'open', null);
    $GLOBALS['fail_post_meta'] = AUTOMUSE_Comments::CAP_META;
    expect(is_wp_error($policy->generate(1, 20)) && !generation_calls(), 'Unpersisted cap cannot silently generate');
};
$tests['random targeting ignores humans and filters caps, cooldown, closed, draft and non-articles'] = function () {
    foreach (range(1, 7) as $id) { article($id); }
    foreach (range(1, 20) as $id) { save_comment(1, 'Human ' . $id); }
    foreach (array('approve', 'spam', 'trash') as $status) { save_comment(2, 'Generated ' . $status, true, $status); }
    $GLOBALS['post_meta'][3][AUTOMUSE_Comments::COOLDOWN_META] = time() + 1000;
    $GLOBALS['posts'][4]->comment_status = 'closed';
    $GLOBALS['posts'][5]->post_status = 'draft';
    $GLOBALS['posts'][7]->post_type = 'page';
    $before = time();
    $result = (new AUTOMUSE_Comments())->generate(5, 0, 'scheduled');
    expect($result['generated'] === 2 && $result['posts'] === 2 && $result['errors'], 'Only eligible articles; report shortfall');
    expect(count(generation_calls()) === 2 && $GLOBALS['post_queries'][0]['orderby'] === 'rand', 'Random query and no wasted API calls');
    foreach (array(1, 6) as $id) {
        $next = get_post_meta($id, AUTOMUSE_Comments::COOLDOWN_META, true);
        expect($next >= $before + 24 * HOUR_IN_SECONDS && $next <= time() + 72 * HOUR_IN_SECONDS, 'Successful insert persists bounded cooldown');
    }
    $again = (new AUTOMUSE_Comments())->generate(1);
    expect(is_wp_error($again) && $again->get_error_code() === 'no_eligible_posts' && count(generation_calls()) === 2, 'No fallback to capped/cooling posts');
};
$tests['explicit manual targets bypass only cooldown and share total cap'] = function () {
    article(1);
    save_comment(1, 'Existing generated', true, 'hold');
    $GLOBALS['post_meta'][1][AUTOMUSE_Comments::COOLDOWN_META] = time() + 9999;
    $_POST = array('count' => 5, 'post_id' => 1);
    $result = ajax('ajax_manual_generate_comments');
    expect(!$result->success && strpos($result->data, 'Created 2 of 5') !== false, 'Partial result must notify using existing error renderer');
    expect((new AUTOMUSE_Comments())->generated_count(1) === 3 && count(generation_calls()) === 2, 'Manual stops at shared cap');
    $again = ajax('ajax_manual_generate_comments');
    expect(!$again->success && strpos($again->data, 'cap') !== false && count(generation_calls()) === 2, 'Capped specific target does not fall back');
    article(2, 'publish', 'closed');
    $_POST['post_id'] = 2;
    expect(!ajax('ajax_manual_generate_comments')->success && count(generation_calls()) === 2, 'Explicit target cannot bypass closed comments');
    article(3);
    $_POST['post_id'] = 'invalid';
    expect(!ajax('ajax_manual_generate_comments')->success && count(generation_calls()) === 2, 'Malformed target must not fall back to random articles');
};
$tests['existing author email formats do not block generated comments'] = function () {
    article(1);
    $GLOBALS['api_responses'][] = array('comment' => array(
        'username' => 'Reader',
        'email' => 'reader@localhost',
        'wp_user_id' => 1,
        'comment_text' => 'A question about the article.',
    ));
    $result = (new AUTOMUSE_Comments())->generate(1, 1, 'manual');
    expect($result['generated'] === 1 && !$result['errors'], 'Preserve the previous email acceptance behavior');
};
$tests['provider, malformed, insertion and persistence failures never advance cooldown or count'] = function () {
    $modes = array('provider', 'malformed', 'insert', 'metadata', 'cooldown');
    foreach ($modes as $mode) {
        reset_state();
        article(1);
        $GLOBALS['post_meta'][1][AUTOMUSE_Comments::COOLDOWN_META] = 123;
        if ($mode === 'provider') { $GLOBALS['api_responses'][] = new WP_Error('upstream', 'Provider unavailable'); }
        if ($mode === 'malformed') { $GLOBALS['api_responses'][] = array('comment' => array('comment_text' => 'Missing author')); }
        if ($mode === 'insert') { $GLOBALS['fail_insert'] = true; }
        if ($mode === 'metadata') { $GLOBALS['fail_comment_meta'] = 'automuse_generated'; }
        if ($mode === 'cooldown') { $GLOBALS['fail_post_meta'] = AUTOMUSE_Comments::COOLDOWN_META; }
        $result = (new AUTOMUSE_Comments())->generate(1);
        expect($result['generated'] === 0 && $result['posts'] === 0 && $result['errors'], $mode . ': failure must propagate');
        expect(!$GLOBALS['comments'] && get_post_meta(1, AUTOMUSE_Comments::COOLDOWN_META, true) === 123, $mode . ': no count/cooldown progress');
        expect(!get_option(AUTOMUSE_Comments::LOCK_OPTION), 'Lock released after failure');
    }
};
$tests['duplicate text is normalized per article and explicit batch stops without retries'] = function () {
    article(1);
    article(2);
    save_comment(1, '<p>A REAL &amp; useful comment.</p>', false, 'trash');
    $duplicate = array('comment' => array('username' => 'Reader', 'email' => 'r@example.com', 'wp_user_id' => 1, 'comment_text' => " a real & useful\n\t comment. "));
    $GLOBALS['api_responses'][] = $duplicate;
    $GLOBALS['post_meta'][1][AUTOMUSE_Comments::COOLDOWN_META] = 123;
    $result = (new AUTOMUSE_Comments())->generate(3, 1);
    expect($result['generated'] === 0 && strpos($result['message'], 'duplicate') !== false, 'Duplicate is explicitly reported');
    expect(count(generation_calls()) === 1 && count($GLOBALS['comments']) === 1, 'No retry or insertion after explicit duplicate');
    expect((new AUTOMUSE_Comments())->generated_count(1) === 0 && get_post_meta(1, AUTOMUSE_Comments::COOLDOWN_META, true) === 123, 'Duplicate consumes neither cap nor cooldown');
    $GLOBALS['api_responses'][] = $duplicate;
    expect((new AUTOMUSE_Comments())->generate(1, 2)['generated'] === 1, 'Same text on another article is allowed');
    article(3);
    $GLOBALS['api_responses'] = array($duplicate, $duplicate, $duplicate);
    $result = (new AUTOMUSE_Comments())->generate(3, 3);
    expect($result['generated'] === 1 && count($GLOBALS['api_responses']) === 1, 'Duplicate within a batch stops further generation attempts');
    expect((new AUTOMUSE_Comments())->generated_count(3) === 1, 'Only the first distinct insertion consumes capacity');
};
$tests['inactive schedules stay paused; due active selection and legacy trigger use shared path'] = function () {
    article(1);
    article(2);
    $scheduler = AUTOMUSE_Scheduler::instance();
    $inactive = array('id' => 10, 'is_active' => false, 'next_run' => null, 'comments_per_run' => 3);
    $GLOBALS['schedules'] = array($inactive);
    $scheduler->setup_schedules();
    expect(!in_array(AUTOMUSE_Scheduler::COMMENT_CRON_HOOK, $GLOBALS['events'], true), 'Paused schedule must not create comment cron');
    $paused = ajax('ajax_trigger_comments');
    expect(!$paused->success && !generation_calls() && count($GLOBALS['api_calls']) === 2, 'Legacy trigger must leave paused backend untouched');
    $future = due_schedule(11);
    $future['next_run'] = gmdate('c', time() + 3600);
    $GLOBALS['schedules'] = array($inactive, $future, due_schedule(12, 2));
    $result = ajax('ajax_trigger_comments');
    expect($result->success && $result->data['count'] === 2, 'Choose active due schedule, not first array item');
    expect(count(generation_calls()) === 2 && generation_calls()[0][2]['generation_source'] === 'scheduled', 'Article-specific scheduled API calls');
    expect(end($GLOBALS['api_calls'])[1] === '/premium/comment-schedules/12/complete', 'Only selected active schedule completed');
    expect(get_option('automuse_last_comment_run')['generated'] === 2, 'Cron result persisted');
    expect(count($GLOBALS['hooks'][AUTOMUSE_Scheduler::COMMENT_CRON_HOOK]) === 1 && count($GLOBALS['hooks']['cron_schedules']) === 1, 'No duplicate scheduler callbacks');
};
$tests['schedule errors and empty eligible sets report failure without canned comments'] = function () {
    $GLOBALS['schedules'] = new WP_Error('api_down', 'Schedule API down');
    $result = ajax('ajax_trigger_comments');
    expect(!$result->success && strpos($result->data, 'Schedule API down') !== false, 'WP_Error guarded before array access');
    $GLOBALS['schedules'] = array(due_schedule());
    $result = AUTOMUSE_Scheduler::instance()->manual_comment_generation();
    expect(!$result['success'] && strpos($result['message'], 'No eligible') !== false && !generation_calls(), 'No-eligible outcome not success');
    expect(end($GLOBALS['api_calls'])[1] === '/premium/comment-schedules/1/complete', 'Empty due slot advances to avoid retry loop');
    expect(get_option('automuse_last_comment_run')['errors'], 'Failure report persisted');
    article(1);
    $GLOBALS['completion'] = new WP_Error('completion_down', 'Completion failed');
    $GLOBALS['schedules'] = array(due_schedule(1, 1));
    $result = AUTOMUSE_Scheduler::instance()->run_comment_generation();
    expect($result['generated'] === 1 && $result['errors'] && strpos($result['message'], 'Completion failed') !== false, 'Insertion success is retained but completion failure is explicit');
};
$tests['overlapping requests are rejected and interrupted locks expire'] = function () {
    article(1);
    $GLOBALS['options'][AUTOMUSE_Comments::LOCK_OPTION] = time() + HOUR_IN_SECONDS;
    $policy = new AUTOMUSE_Comments();
    $result = $policy->generate(1);
    expect(is_wp_error($result) && $result->get_error_code() === 'comment_generation_busy' && !generation_calls(), 'Concurrent producers cannot insert');
    $GLOBALS['options'][AUTOMUSE_Comments::LOCK_OPTION] = time() - 1;
    expect($policy->generate(1)['generated'] === 1 && !get_option(AUTOMUSE_Comments::LOCK_OPTION), 'Expired lock is recovered and released');
};

foreach ($tests as $name => $test) {
    reset_state();
    $test();
    echo "PASS: {$name}\n";
}
echo count($tests) . " behavior groups passed.\n";
