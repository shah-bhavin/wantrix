<?php

namespace App\Support;

/** Ready-made chatbots, so nobody starts from an empty page (like the template gallery in AiSensy / WATI). */
final class BotTemplates
{
    public static function all(): array
    {
        $buttons = fn (string $id, string $text, array $opts, string $footer = '') => ['id' => $id, 'type' => 'buttons', 'text' => $text, 'footer' => $footer, 'options' => $opts];
        $msg = fn (string $id, string $text, ?string $next = null) => ['id' => $id, 'type' => 'message', 'text' => $text, 'next' => $next];
        $ask = fn (string $id, string $text, string $var, ?string $next, string $validate = 'text', string $saveTo = '') =>
            ['id' => $id, 'type' => 'question', 'text' => $text, 'var' => $var, 'validate' => $validate, 'save_to' => $saveTo, 'error_text' => '', 'next' => $next];

        return [
            'welcome' => ['label' => 'Welcome menu', 'icon' => 'hand', 'description' => 'Greets the customer and shows 3 buttons.',
                'trigger' => 'keyword', 'keywords' => ['hi', 'hello', 'menu'], 'match' => 'contains', 'settings' => [],
                'nodes' => [
                    $buttons('n1', 'Hi {{first_name}}! How can we help you today?', [['id' => 'n1_o1', 'title' => 'Our products', 'goto' => 'n2'], ['id' => 'n1_o2', 'title' => 'Pricing', 'goto' => 'n3'], ['id' => 'n1_o3', 'title' => 'Talk to a person', 'goto' => 'n4']]),
                    $msg('n2', 'Here is what we offer: https://example.com/products', 'n5'),
                    $msg('n3', 'Our prices start at Rs 499. Full list: https://example.com/pricing', 'n5'),
                    ['id' => 'n4', 'type' => 'handoff', 'text' => 'Sure! A team member will reply shortly.'],
                    $buttons('n5', 'Is there anything else?', [['id' => 'n5_o1', 'title' => 'Main menu', 'goto' => 'n1'], ['id' => 'n5_o2', 'title' => 'No, thanks', 'goto' => 'n6']]),
                    $msg('n6', 'Thanks for chatting, {{first_name}}!'),
                ]],

            'lead' => ['label' => 'Lead capture', 'icon' => 'user-plus', 'description' => 'Asks name, city and interest, tags the lead and hands over.',
                'trigger' => 'keyword', 'keywords' => ['interested', 'enquiry', 'enquire', 'demo'], 'match' => 'contains', 'settings' => ['timeout_minutes' => 30, 'timeout_text' => 'No problem. Message us any time to continue.'],
                'nodes' => [
                    $ask('n1', 'Great! May I know your name?', 'name', 'n2', 'text', 'name'),
                    $ask('n2', 'Thanks {{name}}. Which city are you in?', 'city', 'n3', 'text', 'custom'),
                    ['id' => 'n3', 'type' => 'list', 'text' => 'What are you interested in?', 'button' => 'Choose service', 'options' => [['id' => 'n3_o1', 'title' => 'Service A', 'goto' => 'n4'], ['id' => 'n3_o2', 'title' => 'Service B', 'goto' => 'n4'], ['id' => 'n3_o3', 'title' => 'Something else', 'goto' => 'n4']]],
                    ['id' => 'n4', 'type' => 'tag', 'tag' => 'lead', 'next' => 'n5'],
                    $msg('n5', 'Thank you {{name}}! Our team will contact you about {{last_choice}} in {{city}}.', 'n6'),
                    ['id' => 'n6', 'type' => 'handoff', 'text' => ''],
                ]],

            'support' => ['label' => 'Support menu', 'icon' => 'life-buoy', 'description' => 'List menu with FAQ answers and a person hand-over.',
                'trigger' => 'keyword', 'keywords' => ['help', 'support'], 'match' => 'contains', 'settings' => [],
                'nodes' => [
                    ['id' => 'n1', 'type' => 'list', 'text' => 'How can we help you?', 'button' => 'Choose a topic', 'options' => [
                        ['id' => 'n1_o1', 'title' => 'Track my order', 'goto' => 'n2'], ['id' => 'n1_o2', 'title' => 'Return policy', 'goto' => 'n3'],
                        ['id' => 'n1_o3', 'title' => 'Payment help', 'goto' => 'n4'], ['id' => 'n1_o4', 'title' => 'Talk to a person', 'goto' => 'n5']]],
                    $ask('n2', 'Please type your order number.', 'order_id', 'n6'),
                    $msg('n3', 'You can return any item within 7 days. Details: https://example.com/returns'),
                    $msg('n4', 'For payment problems write to billing@example.com with your order number.'),
                    ['id' => 'n5', 'type' => 'handoff', 'text' => 'Connecting you to our support team.'],
                    $msg('n6', 'Thanks! We are checking order {{order_id}} and will update you here.', 'n5'),
                ]],

            'appointment' => ['label' => 'Appointment booking', 'icon' => 'calendar-check', 'description' => 'Picks a service, asks date and time, tags and confirms.',
                'trigger' => 'keyword', 'keywords' => ['book', 'appointment'], 'match' => 'contains', 'settings' => [],
                'nodes' => [
                    $buttons('n1', 'What would you like to book?', [['id' => 'n1_o1', 'title' => 'Consultation', 'goto' => 'n2'], ['id' => 'n1_o2', 'title' => 'Service visit', 'goto' => 'n2'], ['id' => 'n1_o3', 'title' => 'Something else', 'goto' => 'n2']]),
                    $ask('n2', 'Which date suits you? (for example 25 Dec)', 'date', 'n3', 'date'),
                    $ask('n3', 'And what time?', 'time', 'n4'),
                    ['id' => 'n4', 'type' => 'set', 'var' => 'summary', 'value' => '{{last_choice}} on {{date}} at {{time}}', 'save_to' => '', 'next' => 'n5'],
                    ['id' => 'n5', 'type' => 'tag', 'tag' => 'appointment', 'next' => 'n6'],
                    $msg('n6', 'Request received: {{summary}}. We will confirm shortly.', 'n7'),
                    ['id' => 'n7', 'type' => 'handoff', 'text' => ''],
                ]],

            'hours' => ['label' => 'Away message', 'icon' => 'moon', 'description' => 'Replies outside working hours and collects a call-back request.',
                'trigger' => 'outside_hours', 'keywords' => [], 'match' => 'contains', 'settings' => ['start' => '09:00', 'end' => '18:00'],
                'nodes' => [
                    $msg('n1', 'Hi! We are closed right now. We are open 9 AM to 6 PM.', 'n2'),
                    $ask('n2', 'Leave your name and we will call you back when we open.', 'name', 'n3', 'text', 'name'),
                    ['id' => 'n3', 'type' => 'tag', 'tag' => 'callback', 'next' => 'n4'],
                    $msg('n4', 'Thanks {{name}}! We will reply as soon as we open.'),
                ]],

            'order_status' => ['label' => 'Order status (API)', 'icon' => 'package-search', 'description' => 'Asks the order number, calls your server, replies with the answer.',
                'trigger' => 'keyword', 'keywords' => ['order status', 'track'], 'match' => 'contains', 'settings' => [],
                'nodes' => [
                    $ask('n1', 'Please type your order number.', 'order_id', 'n2'),
                    ['id' => 'n2', 'type' => 'api', 'method' => 'GET', 'url' => 'https://example.com/api/orders/{{order_id}}', 'body' => '', 'header_name' => 'Authorization', 'header_value' => 'Bearer YOUR_KEY',
                        'map' => [['var' => 'order_status', 'path' => 'data.status'], ['var' => 'eta', 'path' => 'data.eta']], 'next' => 'n3', 'error_next' => 'n4'],
                    $msg('n3', 'Order {{order_id}} is {{order_status}}. Expected delivery: {{eta}}.'),
                    $msg('n4', 'Sorry, we could not find that order.', 'n5'),
                    ['id' => 'n5', 'type' => 'handoff', 'text' => 'A team member will check this for you.'],
                ]],
        ];
    }

    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }
}
