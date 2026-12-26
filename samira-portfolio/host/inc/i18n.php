<?php
declare(strict_types=1);

if (!defined('SAMIRA')) {
    http_response_code(403);
    exit;
}

/** Interface strings. Editable texts (introductions, biography, CV) live in data/site.json. */
function dict(string $l): array
{
    static $d = [
        'en' => [
            'practice' => ['title' => 'Practice', 'interests' => 'Research interests', 'research' => 'Research & process', 'notes' => 'Notes'],
            'files' => ['cv' => 'CV (PDF)', 'portfolio' => 'Selected portfolio (PDF)', 'project' => 'Project PDF', 'downloads' => 'Downloads', 'form' => 'Send a message here', 'read' => 'Read statement', 'technical' => 'Technical information', 'installation' => 'Installation views'],
            'nav' => ['works' => 'Works', 'practice' => 'Practice', 'about' => 'About', 'journal' => 'Journal', 'cv' => 'CV', 'contact' => 'Contact'],
            'skip' => 'Skip to content', 'menu' => 'Menu', 'close' => 'Close',
            'theme' => ['dark' => 'Dark', 'light' => 'Light', 'label' => 'Switch to %s theme'],
            'video' => ['film' => 'Film', 'play' => 'Play', 'pause' => 'Pause', 'full' => 'Full screen'],
            'statement' => 'Artist statement',
            'home' => ['works' => 'Selected works', 'all' => 'All works', 'more' => 'About the artist', 'practice' => 'On the practice', 'enter' => 'Enter the series', 'plates' => 'Plates', 'photos' => '%s photographs'],
            'works' => ['title' => 'Works', 'ongoing' => 'Ongoing', 'plates' => 'Photographs', 'medium' => 'Medium', 'year' => 'Year', 'view' => 'View project'],
            'gallery' => ['single' => 'Single', 'index' => 'Index', 'view' => 'View', 'of' => ' / '],
            'project' => ['next' => 'Next project', 'prev' => 'Previous project', 'back' => 'All works', 'more' => 'More projects', 'about' => 'About this work'],
            'about' => ['title' => 'About', 'themes' => 'Selected themes', 'cv' => 'Full CV'],
            'cv' => ['title' => 'Curriculum Vitae', 'download' => 'Download PDF', 'based' => 'Based in Tehran',
                     'profile' => 'Profile', 'education' => 'Education', 'projects' => 'Selected projects', 'exhibitions' => 'Exhibitions',
                     'publications' => 'Publications', 'awards' => 'Awards & grants', 'contact' => 'Contact'],
            'journal' => ['title' => 'Journal', 'intro' => 'Occasional notes on photography and the texts that accompany the work.', 'back' => 'All notes', 'read' => 'Read'],
            'contact' => ['title' => 'Contact', 'email' => 'Email', 'instagram' => 'Instagram', 'location' => 'Location',
                          'topic' => 'Enquiry', 'topics' => ['exhibition' => 'Exhibition', 'commission' => 'Commission', 'collaboration' => 'Collaboration', 'other' => 'Other'],
                          'name' => 'Name', 'from' => 'Your email', 'message' => 'Message', 'send' => 'Send message',
                          'note' => 'Your message goes straight to the artist. You can also write to the address on the left.',
                          'sent' => 'Thank you — your message has been sent.', 'error' => 'The message could not be sent. Please check the fields and try again, or write by email.',
                          'busy' => 'Too many messages in a short time. Please try again later, or write by email.'],
            'footer' => ['rights' => 'All images © %s. All rights reserved.'],
            'lb' => ['close' => 'Close', 'prev' => 'Previous', 'next' => 'Next'],
            'notfound' => 'This page could not be found.', 'home_link' => 'Home',
        ],
        'fa' => [
            'practice' => ['title' => 'مسیر هنری', 'interests' => 'حوزه‌های پژوهش', 'research' => 'پژوهش و روند کار', 'notes' => 'یادداشت‌ها'],
            'files' => ['cv' => 'رزومه (PDF)', 'portfolio' => 'منتخب آثار (PDF)', 'project' => 'PDF مجموعه', 'downloads' => 'دریافت فایل‌ها', 'form' => 'ارسال پیام از همین‌جا', 'read' => 'خواندن بیانیه', 'technical' => 'اطلاعات فنی', 'installation' => 'نمای چیدمان'],
            'nav' => ['works' => 'آثار', 'practice' => 'مسیر هنری', 'about' => 'درباره', 'journal' => 'یادداشت‌ها', 'cv' => 'رزومه', 'contact' => 'تماس'],
            'skip' => 'رفتن به محتوا', 'menu' => 'فهرست', 'close' => 'بستن',
            'theme' => ['dark' => 'تیره', 'light' => 'روشن', 'label' => 'رفتن به حالت %s'],
            'video' => ['film' => 'ویدیو', 'play' => 'پخش', 'pause' => 'توقف', 'full' => 'تمام‌صفحه'],
            'statement' => 'بیانیه‌ی هنرمند',
            'home' => ['works' => 'آثار', 'all' => 'همه‌ی آثار', 'more' => 'درباره‌ی هنرمند', 'practice' => 'درباره‌ی کار', 'enter' => 'ورود به مجموعه', 'plates' => 'تصاویر', 'photos' => '%s عکس'],
            'works' => ['title' => 'آثار', 'ongoing' => 'در حال انجام', 'plates' => 'عکس‌ها', 'medium' => 'مدیوم', 'year' => 'سال', 'view' => 'دیدن پروژه'],
            'gallery' => ['single' => 'تک‌عکس', 'index' => 'فهرست', 'view' => 'حالت نمایش', 'of' => ' از '],
            'project' => ['next' => 'مجموعه‌ی بعدی', 'prev' => 'مجموعه‌ی قبلی', 'back' => 'همه‌ی آثار', 'more' => 'مجموعه‌های دیگر', 'about' => 'درباره‌ی مجموعه'],
            'about' => ['title' => 'درباره', 'themes' => 'محورهای منتخب', 'cv' => 'رزومه‌ی کامل'],
            'cv' => ['title' => 'رزومه', 'download' => 'دریافت PDF', 'based' => 'ساکن تهران',
                     'profile' => 'معرفی', 'education' => 'تحصیلات', 'projects' => 'پروژه‌های منتخب', 'exhibitions' => 'نمایشگاه‌ها',
                     'publications' => 'انتشارات', 'awards' => 'جوایز و گرنت‌ها', 'contact' => 'تماس'],
            'journal' => ['title' => 'یادداشت‌ها', 'intro' => 'یادداشت‌هایی گاه‌به‌گاه درباره‌ی عکاسی و متن‌هایی که همراه اثرند.', 'back' => 'همه‌ی یادداشت‌ها', 'read' => 'ادامه'],
            'contact' => ['title' => 'تماس', 'email' => 'ایمیل', 'instagram' => 'اینستاگرام', 'location' => 'مکان',
                          'topic' => 'موضوع', 'topics' => ['exhibition' => 'نمایشگاه', 'commission' => 'سفارش اثر', 'collaboration' => 'همکاری', 'other' => 'دیگر'],
                          'name' => 'نام', 'from' => 'ایمیل شما', 'message' => 'پیام', 'send' => 'ارسال پیام',
                          'note' => 'پیام شما مستقیم به دست هنرمند می‌رسد. می‌توانید به نشانی ایمیل هم بنویسید.',
                          'sent' => 'سپاس — پیام شما فرستاده شد.', 'error' => 'پیام فرستاده نشد. لطفاً فیلدها را بررسی کنید و دوباره بفرستید، یا ایمیل بزنید.',
                          'busy' => 'در زمان کوتاهی پیام‌های زیادی فرستاده شده است. لطفاً بعداً امتحان کنید یا ایمیل بزنید.'],
            'footer' => ['rights' => 'تمام تصاویر © %s. همه‌ی حقوق محفوظ است.'],
            'lb' => ['close' => 'بستن', 'prev' => 'قبلی', 'next' => 'بعدی'],
            'notfound' => 'این صفحه یافت نشد.', 'home_link' => 'خانه',
        ],
    ];
    return $d[$l];
}
