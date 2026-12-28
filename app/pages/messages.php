<?php
declare(strict_types=1);

/** Messages visitors sent through the owner's contact form. */

const MESSAGES_PER_PAGE = 20;
/** Button => [new status, what the owner is told]. */
const MESSAGE_ACTIONS = [
    'read' => ['read', 'Marked as read'], 'unread' => ['unread', 'Marked as unread'], 'replied' => ['replied', 'Marked as replied'],
    'archive' => ['archived', 'Message archived'], 'restore' => ['read', 'Message moved out of the archive'],
];
const MESSAGE_FILTERS = ['' => 'Inbox', 'unread' => 'Unread', 'read' => 'Read', 'replied' => 'Replied', 'archived' => 'Archived'];

function page_messages(): void
{
    $user = require_login();
    $userId = (int) $user['id'];
    $here = dashboard_url('messages');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        change_message($userId, input('action'), $here);
    }
    if (isset($_GET['delete'])) {
        $message = own_message($userId, $_GET['delete']);
        show_delete_page(...[...delete_message_question($message), 'url' => $here, 'back' => dashboard_url('messages', ['id' => $message['id']]), 'section' => 'messages']);
    }
    if (isset($_GET['id'])) {
        $message = own_message($userId, $_GET['id']);
        show_page('dashboard/message', ['title' => "Message from {$message['sender_name']}", 'message' => $message, 'scripts' => ['message']], 200, 'dashboard');
        return;
    }

    $filter = $_GET['status'] ?? '';
    $page = $_GET['page'] ?? '1';
    if (!is_string($filter) || !isset(MESSAGE_FILTERS[$filter]) || !is_string($page) || !preg_match('/\A[1-9][0-9]{0,5}\z/', $page)) {
        not_found();
    }
    $status = $filter === '' ? null : $filter;
    $pages = max(1, (int) ceil(count_messages($userId, $status) / MESSAGES_PER_PAGE));
    // Archiving the last message of a page must not lead to a missing page.
    $page = min((int) $page, $pages);
    show_page('dashboard/messages', [
        'title' => 'Messages', 'filter' => $filter, 'page' => $page, 'pages' => $pages, 'username' => $user['username'],
        'messages' => own_messages($userId, $status, MESSAGES_PER_PAGE, ($page - 1) * MESSAGES_PER_PAGE),
        'isPublished' => (bool) find_settings($userId)['is_published'],
    ], 200, 'dashboard');
}

function own_message(int $userId, mixed $id): array
{
    return find_message($userId, record_id($id)) ?? not_found();
}

function change_message(int $userId, string $action, string $here): never
{
    $message = own_message($userId, input('id'));
    $id = (int) $message['id'];
    if ($action === 'delete') {
        delete_message($userId, $id);
        flash('Message deleted');
        redirect($here);
    }
    [$status, $told] = MESSAGE_ACTIONS[$action] ?? not_found();
    // Opening a message marks it as read by itself. It must not undo "Replied" in another tab.
    $opened = input('opened') === '1';
    if (!$opened || $message['status'] === 'unread') {
        set_message_status($userId, $id, $status);
    }
    if ($opened) {
        http_response_code(204);
        exit;
    }
    $undo = array_search($message['status'], array_map(static fn (array $row): string => $row[0], MESSAGE_ACTIONS), true);
    flash($told, 'success', ['url' => $here, 'fields' => ['action' => $undo, 'id' => $id, 'from' => 'list']]);
    // An unread message would be marked as read again if its page were shown. Undo returns to the list.
    redirect(in_array($action, ['read', 'replied'], true) && input('from') !== 'list' ? dashboard_url('messages', ['id' => $id]) : $here);
}

function delete_message_question(array $message): array
{
    return [
        'title' => 'Delete this message?', 'text' => "This deletes the message from {$message['sender_name']} for good. The copy in your email, if there is one, stays.",
        'fields' => ['action' => 'delete', 'id' => $message['id']], 'button' => 'Delete message',
    ];
}

/** Opens the owner's own email app with the address and subject filled in. */
function reply_address(array $message): string
{
    $subject = $message['subject'] === null ? 'Your message' : 'Re: ' . $message['subject'];
    return 'mailto:' . str_replace('%40', '@', rawurlencode($message['sender_email'])) . '?subject=' . rawurlencode($subject);
}

function message_tag(array $message): string
{
    return match ($message['status']) {
        'unread' => component('tag', ['label' => 'Unread', 'icon' => 'envelope-simple']),
        'replied' => component('tag', ['label' => 'Replied', 'icon' => 'check', 'tone' => 'success']),
        'archived' => component('tag', ['label' => 'Archived', 'icon' => 'archive']),
        default => '',
    };
}
