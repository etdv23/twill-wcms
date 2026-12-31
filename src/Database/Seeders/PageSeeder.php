<?php

namespace Etdv\Wcms\Database\Seeders;

use Etdv\Wcms\Database\Seeders\Support\Blocks;
use Etdv\Wcms\Database\Seeders\Support\DemoContent;
use Etdv\Wcms\Database\Seeders\Support\DemoMedia;
use Etdv\Wcms\Database\Seeders\Support\DemoText;
use Etdv\Wcms\Twill\Capsules\Pages\Models\Page;
use Etdv\Wcms\Twill\Capsules\Pages\Repositories\PageRepository;
use Illuminate\Database\Seeder;

/**
 * Run after PostSeeder so the Posts Archive examples have content to list.
 */
class PageSeeder extends Seeder
{
    private const SECTION = 'max-w-6xl';

    public function __construct(private readonly PageRepository $pages) {}

    public function run(): void
    {
        DemoContent::seed(function (): void {
            $this->seedCompanyPages();
            $this->seedBlockPages();
            $this->seedTemplatePages();

            // Last, because its buttons link to the other pages.
            $this->page('home', 'Home', fn (): array => $this->homeBlocks(), [
                'template' => 'full-width',
                '_seo_title' => ['en' => 'Demo site'],
                '_seo_description' => ['en' => 'A demo site that shows every block, template and menu feature of the package.'],
                'medias' => ['_seo_image' => DemoMedia::field(['panorama'], ['default' => ['name' => 'default', 'ratio' => 1200 / 630]])],
            ]);
        });
    }

    private function seedCompanyPages(): void
    {
        $this->page('contact', 'Contact', fn (): array => $this->contactBlocks());
        $this->page('questions', 'Questions', fn (): array => $this->questionBlocks());
        $this->page('about', 'About us', fn (): array => $this->aboutBlocks(), [
            'title' => ['en' => 'About us', 'vi' => 'Về chúng tôi'],
            'slug' => ['en' => 'about', 'vi' => 've-chung-toi'],
            'excerpt' => ['en' => 'Who we are and how we work.', 'vi' => 'Chúng tôi là ai và làm việc như thế nào.'],
            'languages' => DemoContent::languages(['en', 'vi']),
        ]);
        $this->page('team', 'Our team', fn (): array => $this->teamBlocks(), parent: 'about');
        $this->page('history', 'Our history', fn (): array => $this->historyBlocks(), parent: 'about');
        $this->page('unpublished-draft', 'Unpublished draft', fn (): array => [
            $this->intro('<h1>Unpublished draft</h1><p>Visitors must not see this page. Its Posts Archive has no posts yet, which a draft allows and publishing refuses.</p>'),
            Blocks::postsArchive('selected', 'Choose some posts first'),
        ], ['published' => false]);
    }

    private function seedBlockPages(): void
    {
        $this->page('blocks', 'Blocks', fn (): array => $this->blocksOverview());
        $this->page('text-and-image', 'Text and image', fn (): array => $this->textAndImageBlocks(), parent: 'blocks');
        $this->page('banner', 'Banner', fn (): array => $this->bannerBlocks(), parent: 'blocks');
        $this->page('buttons', 'Buttons', fn (): array => $this->buttonBlocks(), parent: 'blocks');
        $this->page('group', 'Group', fn (): array => $this->groupBlocks(), parent: 'blocks');
        $this->page('grid', 'Grid', fn (): array => $this->gridBlocks(), parent: 'blocks');
        $this->page('gallery', 'Gallery', fn (): array => $this->galleryBlocks(), parent: 'blocks');
        $this->page('accordion', 'Accordion', fn (): array => $this->accordionBlocks(), parent: 'blocks');
        $this->page('posts-archive', 'Posts Archive', fn (): array => $this->postsArchiveBlocks(), parent: 'blocks');
    }

    private function seedTemplatePages(): void
    {
        $this->page('product-tour', 'Product tour', fn (): array => $this->productTourBlocks(), ['template' => 'full-width']);
        $this->page('campaign', 'Campaign', fn (): array => $this->campaignBlocks(), ['template' => 'blank']);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function homeBlocks(): array
    {
        return [
            Blocks::banner([
                'banner_surtitle' => 'Demo site',
                'banner_title' => 'Build pages people enjoy reading',
                'banner_subtitle' => 'Compose text, images and posts from a small set of blocks.',
                'banner_description' => '<p>Everything on this site was made in the block editor. Open any page in the admin to see how it was put together.</p>',
                'banner_preset' => 'hero',
                'banner_heading_level' => 'h1',
            ], [
                Blocks::button('Take the tour', DemoContent::page('product-tour'), ['style' => 'primary', 'radius' => 'full', 'icon_key' => 'lucide:arrow-right', 'icon_position' => 'right']),
                Blocks::button('See all blocks', DemoContent::page('blocks'), ['radius' => 'full']),
            ], backgroundImage: 'panorama'),
            Blocks::grid([
                $this->card('Write', 'A rich-text editor with headings, lists, quotes and images that stay where you put them.'),
                $this->card('Arrange', 'Twelve columns on every screen size, so a page can be as simple or as detailed as you need.'),
                $this->card('Publish', 'Drafts, scheduled posts and revisions. Nothing goes live before you say so.'),
            ], ['html_classes' => self::SECTION] + Blocks::padding('grid', 12, 4)),
            Blocks::banner([
                'banner_surtitle' => 'About us',
                'banner_title' => 'A small team with patient tools',
                'banner_description' => '<p>We started with two people and one shared desk. Today we build publishing tools for teams who care about words, and we still answer every message ourselves.</p>',
                'banner_html_classes' => self::SECTION,
            ], [
                Blocks::button('Meet the team', DemoContent::page('team'), ['icon_key' => 'lucide:users']),
            ], sideImage: 'forest'),
            Blocks::postsArchive('featured', 'Featured posts', '<p>Posts with a star in the admin listing.</p>', count: 3, settings: ['posts_archive_html_classes' => self::SECTION] + Blocks::padding('posts_archive', 12, 4)),
            Blocks::group([
                Blocks::text('<h2>Ready to try it?</h2><p>Ask us anything. We usually reply on the same day.</p>'),
                Blocks::buttonsGroup([
                    Blocks::button('Contact us', DemoContent::page('contact'), ['style' => 'primary', 'icon_key' => 'lucide:mail']),
                    Blocks::button('Read the questions', DemoContent::page('questions'), ['style' => 'link']),
                ]),
            ], ['html_classes' => self::SECTION, 'group_border_radius' => '2xl'] + Blocks::padding('group', 12, 12), gradient: ['#1E3A8A', '#0F766E']),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function aboutBlocks(): array
    {
        return [
            Blocks::banner([
                'banner_surtitle' => ['en' => 'About us', 'vi' => 'Về chúng tôi'],
                'banner_title' => ['en' => 'We make small tools that last', 'vi' => 'Chúng tôi tạo ra những công cụ nhỏ nhưng bền'],
                'banner_description' => [
                    'en' => '<p>We believe that good software gets out of the way. Our tools do a few things, do them well, and still work the same way five years later.</p>',
                    'vi' => '<p>Chúng tôi tin rằng phần mềm tốt là phần mềm không gây cản trở. Công cụ của chúng tôi làm ít việc, làm tốt, và năm năm sau vẫn hoạt động như vậy.</p>',
                ],
                'banner_heading_level' => 'h1',
                'banner_image_position' => 'left',
            ], sideImage: 'sand'),
            Blocks::grid([
                Blocks::column([
                    Blocks::text([
                        'en' => '<h2>How it began</h2><p>Our first customer was a village newspaper with one editor and no budget. She needed to publish a story in ten minutes, between two phone calls. That is still the test we use for everything we make.</p><p>Since then the team has grown, but the desk is the same one. It is a little more crowded now, and there is a better coffee machine.</p><h2>What we care about</h2><p>Plain language, fair prices and no surprises. We say no more often than yes, and we explain why when we do.</p>',
                        'vi' => '<h2>Khởi đầu</h2><p>Khách hàng đầu tiên của chúng tôi là một tờ báo làng chỉ có một biên tập viên và không có ngân sách. Cô ấy cần đăng một bài viết trong mười phút, giữa hai cuộc điện thoại. Đến nay chúng tôi vẫn dùng phép thử đó cho mọi sản phẩm.</p><h2>Điều chúng tôi quan tâm</h2><p>Ngôn ngữ dễ hiểu, giá cả hợp lý và không có bất ngờ.</p>',
                    ]),
                ], 8),
                Blocks::column([
                    Blocks::group([
                        Blocks::text([
                            'en' => '<h3>At a glance</h3><ul><li>Founded in 2015</li><li>24 people</li><li>Offices in two cities</li></ul>',
                            'vi' => '<h3>Tóm tắt</h3><ul><li>Thành lập năm 2015</li><li>24 thành viên</li><li>Văn phòng tại hai thành phố</li></ul>',
                        ]),
                    ], $this->panel('#F1F5F9')),
                ], 4),
            ], ['gap' => 'gap-12']),
            Blocks::buttonsGroup([
                Blocks::button(['en' => 'Meet the team', 'vi' => 'Gặp gỡ đội ngũ'], '/about/team', ['style' => 'primary']),
                Blocks::button(['en' => 'Read our history', 'vi' => 'Đọc lịch sử'], '/about/history'),
            ], Blocks::padding('buttons_group', 8)),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function teamBlocks(): array
    {
        $member = static fn (string $image, string $name, string $role): array => Blocks::column([
            Blocks::image($image, "<p><strong>{$name}</strong><br>{$role}</p>"),
        ], 3, tablet: 6);

        return [
            $this->intro('<h1>Our team</h1><p>Eight of us work on the product every day. You will meet at least two of them if you write to support, because everybody takes a turn.</p>'),
            Blocks::grid([
                $member('portrait-coral', 'Ana', 'Design'),
                $member('portrait-mint', 'Minh', 'Engineering'),
                $member('portrait-coral', 'Lee', 'Editorial'),
                $member('portrait-mint', 'Sam', 'Support'),
            ]),
            Blocks::group([
                Blocks::text('<h2>Work with us</h2><p>We are looking for a designer and an editor. Remote is fine, and so is part-time.</p>'),
                Blocks::buttonsGroup([Blocks::button('Say hello', DemoContent::page('contact'), ['style' => 'primary'])]),
            ], ['group_border_style' => 'dashed', 'group_border_width' => '2', 'group_border_color' => '#0E7490', 'group_border_radius' => 'xl'] + Blocks::padding('group', 8, 8)),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function historyBlocks(): array
    {
        $year = static fn (string $year, string $title, string $text): array => Blocks::grid([
            Blocks::column([Blocks::text("<h2>{$year}</h2>")], 2, tablet: 3),
            Blocks::column([Blocks::text("<h3>{$title}</h3><p>{$text}</p>")], 10, tablet: 9),
        ], ['gap' => 'gap-6'] + Blocks::padding('grid', 4));

        return [
            $this->intro('<h1>Our history</h1><p>Ten years in five steps.</p>'),
            $year('2015', 'One desk, two people', 'We built the first version in a borrowed room above a bakery. It smelled wonderful and the internet connection failed every afternoon.'),
            $year('2018', 'The first hundred customers', 'Most of them found us through a friend. We hired our first support person, who still answers messages today.'),
            $year('2020', 'Everybody goes home', 'The office closed for a year. We learned to write things down, and we never stopped.'),
            $year('2023', 'A second city', 'Three colleagues moved, so we opened an office where they went instead of asking them to come back.'),
            $year('2026', 'Version 3', 'A new editor, a new grid and the same test: can someone publish a story in ten minutes?'),
            Blocks::image('dusk', '<p>The view from the second office.</p>', Blocks::padding('image', 8)),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function contactBlocks(): array
    {
        return [
            Blocks::grid([
                Blocks::column([
                    Blocks::text('<h1>Contact</h1><p>Write to us about anything. A person reads every message, and most replies go out on the same day.</p><p>If you are reporting a problem, tell us which page you were on and what you expected to see. A screenshot helps more than a long description.</p>'),
                    Blocks::buttonsGroup([
                        Blocks::button('Send an email', 'mailto:hello@example.com', ['style' => 'primary', 'icon_key' => 'lucide:mail']),
                        Blocks::button('Call us', 'tel:+10000000000', ['icon_key' => 'lucide:phone']),
                    ]),
                ], 7),
                Blocks::column([
                    Blocks::group([Blocks::text('<h3>Opening hours</h3><p>Monday to Thursday<br>9:00 to 17:00</p><p>Friday<br>9:00 to 14:00</p>')], $this->panel('#ECFEFF')),
                ], 5),
            ], ['gap' => 'gap-12'] + Blocks::padding('grid', 12)),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function questionBlocks(): array
    {
        return [
            $this->intro('<h1>Questions</h1><p>Short answers to the things people ask us most. This Accordion also adds FAQ data for search engines.</p>'),
            Blocks::accordion([
                ['Can I try it for free?', '<p>Yes. The trial lasts 30 days and includes everything. We do not ask for a card.</p>'],
                ['Which languages can I publish in?', '<p>As many as you like. Each language has its own text, address and publication switch, so you can publish a page in one language while you still translate it into the next.</p>'],
                ['Can I move my old content?', '<p>In most cases we can help.</p><ol><li>Export the old content.</li><li>Send us a sample of ten pages.</li><li>We reply with a plan and a price.</li></ol>'],
                ['Who owns what I publish?', '<p>You do. You can export everything at any time, including images and revisions.</p>'],
            ], ['accordion_output_faq_schema' => true, 'accordion_heading_level' => 'h2']),
            Blocks::buttonsGroup([Blocks::button('Ask something else', '/contact', ['style' => 'primary', 'icon_key' => 'lucide:circle-help'])], ['buttons_group_alignment' => 'center'] + Blocks::padding('buttons_group', 8)),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function blocksOverview(): array
    {
        $link = fn (string $title, string $text, string $path): array => Blocks::column([
            Blocks::group([
                Blocks::text("<h3>{$title}</h3><p>{$text}</p>"),
                Blocks::buttonsGroup([Blocks::button('See examples', $path, ['style' => 'link', 'icon_key' => 'lucide:arrow-right', 'icon_position' => 'right'])]),
            ], $this->panel('#F8FAFC')),
        ], 4, tablet: 6);

        return [
            $this->intro('<h1>Blocks</h1><p>One page for each block, with its settings side by side.</p>'),
            Blocks::grid([
                $link('Text and image', 'Rich text, captions and image sizes.', '/blocks/text-and-image'),
                $link('Banner', 'Openings and calls to action, with every background.', '/blocks/banner'),
                $link('Buttons', 'Styles, corners, icons and destinations.', '/blocks/buttons'),
                $link('Group', 'Panels with a background, a border and a layout.', '/blocks/group'),
                $link('Grid', 'Twelve columns, per screen size.', '/blocks/grid'),
                $link('Gallery', 'A grid of images or a carousel.', '/blocks/gallery'),
                $link('Accordion', 'Questions that open one at a time.', '/blocks/accordion'),
                $link('Posts Archive', 'Posts you select, a category or featured posts.', '/blocks/posts-archive'),
            ]),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function textAndImageBlocks(): array
    {
        return [
            $this->intro('<h1>Text and image</h1><p>Rich text is centred when it sits directly on the page.</p>'),
            Blocks::text(DemoText::section('layout').DemoText::section('steps')),
            $this->label('Image with a caption'),
            Blocks::image('ocean', '<p>Captions can hold <strong>formatting</strong> and <a href="/blog">links</a>.</p>'),
            $this->label('Image without a caption, 480 pixels wide'),
            Blocks::image('square', settings: ['image_width' => '480']),
            $this->label('Tall image with space around it'),
            Blocks::image('portrait-mint', '<p>12 steps of padding above and below.</p>', ['image_width' => '360'] + Blocks::padding('image', 12)),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function bannerBlocks(): array
    {
        $button = static fn (string $label, string $style = 'primary'): array => Blocks::button($label, '/contact', ['style' => $style]);
        $spaced = ['banner_margin_bottom' => 'mb-8'];

        return [
            $this->intro('<h1>Banner</h1><p>A Banner holds a heading, text, an image and up to three buttons.</p>'),
            Blocks::banner(['banner_surtitle' => 'Surtitle', 'banner_title' => 'No background, aligned left', 'banner_subtitle' => 'The subtitle sits below the title', 'banner_description' => '<p>The description can hold <strong>formatted text</strong> and a <a href="/blog">link</a>.</p>'], [$button('Filled'), $button('Outline', 'secondary'), $button('Text', 'link')]),
            Blocks::banner(['banner_title' => 'Solid background, centred', 'banner_subtitle' => 'With dark text on a light colour', 'banner_content_alignment' => 'center', 'banner_background_mode' => 'solid', 'banner_background_color' => '#FEF3C7', 'banner_border_radius' => '2xl'] + $spaced, [$button('Continue')]),
            Blocks::banner(['banner_title' => 'Solid background, aligned right', 'banner_subtitle' => 'With light text on a dark colour', 'banner_content_alignment' => 'right', 'banner_background_mode' => 'solid', 'banner_background_color' => '#1E293B', 'banner_text_theme' => 'light', 'banner_border_radius' => '2xl'] + $spaced, [$button('Continue'), $button('Not now', 'link')]),
            Blocks::banner(['banner_title' => 'Gradient with three colours', 'banner_gradient_direction' => 'top-left-bottom-right', 'banner_border_radius' => '2xl'] + $spaced, [$button('Continue', 'secondary')], gradient: ['#7C3AED', '#DB2777', '#EA580C']),
            Blocks::banner(['banner_surtitle' => 'Hero size', 'banner_title' => 'Image background', 'banner_subtitle' => 'The image is darkened so that the text stays readable', 'banner_preset' => 'hero', 'banner_border_radius' => '2xl'] + $spaced, [$button('Continue')], backgroundImage: 'sunset'),
            Blocks::banner(['banner_title' => 'Side image on the right', 'banner_description' => '<p>On a phone, the image moves below the text.</p>'], [$button('Continue')], sideImage: 'ocean'),
            Blocks::banner(['banner_title' => 'Side image on the left', 'banner_description' => '<p>With a border around the whole banner.</p>', 'banner_image_position' => 'left', 'banner_border_style' => 'solid', 'banner_border_width' => '2', 'banner_border_color' => '#94A3B8', 'banner_border_radius' => 'xl'], [$button('Continue', 'secondary')], sideImage: 'forest'),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buttonBlocks(): array
    {
        $styles = static fn (array $settings = []): array => [
            Blocks::button('Filled', '/contact', ['style' => 'primary'] + $settings),
            Blocks::button('Outline', '/contact', ['style' => 'secondary'] + $settings),
            Blocks::button('Text', '/contact', ['style' => 'link'] + $settings),
        ];

        return [
            $this->intro('<h1>Buttons</h1><p>A Buttons Group holds one to six buttons.</p>'),
            $this->label('Styles'),
            Blocks::buttonsGroup($styles()),
            $this->label('Corners'),
            Blocks::buttonsGroup(array_map(static fn (string $radius): array => Blocks::button(ucfirst($radius), '/contact', ['style' => 'primary', 'radius' => $radius]), ['none', 'sm', 'lg', '2xl', 'full'])),
            $this->label('Icons'),
            Blocks::buttonsGroup([
                ...$styles(['icon_key' => 'lucide:download']),
                ...$styles(['icon_key' => 'lucide:arrow-right', 'icon_position' => 'right']),
            ]),
            $this->label('Destinations'),
            Blocks::buttonsGroup([
                Blocks::button('A page', DemoContent::page('about'), ['icon_key' => 'lucide:layers']),
                Blocks::button('A post', DemoContent::post('version-3-is-here'), ['icon_key' => 'lucide:newspaper']),
                Blocks::button('An email address', 'mailto:hello@example.com', ['icon_key' => 'lucide:mail']),
                Blocks::button('Another site, in a new tab', 'https://example.com', ['icon_key' => 'lucide:external-link', 'icon_position' => 'right', 'open_in_new_tab' => true]),
                Blocks::button('Hidden, because this post is a draft', DemoContent::post('hidden-draft')),
            ]),
            $this->label('Left, centre and right'),
            ...array_map(static fn (string $alignment): array => Blocks::buttonsGroup([Blocks::button(ucfirst($alignment), '/contact')], ['buttons_group_alignment' => $alignment]), ['left', 'center', 'right']),
            $this->label('On a dark background'),
            Blocks::group([Blocks::buttonsGroup($styles(['radius' => 'full']))], ['group_background_mode' => 'solid', 'group_background_color' => '#0F172A', 'group_text_theme' => 'light', 'group_border_radius' => 'xl'] + Blocks::padding('group', 8, 8)),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function groupBlocks(): array
    {
        $text = static fn (string $title, string $text = 'A Group keeps related blocks together.'): array => Blocks::text("<h3>{$title}</h3><p>{$text}</p>");
        $spaced = ['group_margin_bottom' => 'mb-8'];
        $row = static fn (string $distribution): array => Blocks::group([
            Blocks::text('<p><strong>First</strong></p>'),
            Blocks::text('<p><strong>Second</strong></p>'),
            Blocks::text('<p><strong>Third</strong></p>'),
        ], ['layout' => 'row', 'distribution' => $distribution, 'group_border_style' => 'solid', 'group_border_color' => '#CBD5E1', 'group_border_radius' => 'lg', 'group_margin_bottom' => 'mb-4'] + Blocks::padding('group', 4, 6));

        return [
            $this->intro('<h1>Group</h1><p>A Group gives several blocks one background, one border and one layout.</p>'),
            Blocks::group([$text('Solid colour')], $spaced + $this->panel('#E0F2FE')),
            Blocks::group([$text('Gradient, left to right')], ['group_gradient_direction' => 'left-right', 'group_border_radius' => 'xl'] + $spaced + Blocks::padding('group', 8, 8), gradient: ['#4338CA', '#0891B2']),
            Blocks::group([$text('Image background', 'The image is darkened so that the text stays readable.')], ['group_border_radius' => '3xl'] + $spaced + Blocks::padding('group', 12, 12), backgroundImage: 'forest'),
            ...array_map(static fn (string $style): array => Blocks::group([$text(ucfirst($style).' border')], ['group_border_style' => $style, 'group_border_width' => '4', 'group_border_color' => '#F97316', 'group_border_radius' => 'lg'] + $spaced + Blocks::padding('group', 6, 6)), ['solid', 'dashed', 'dotted', 'double']),
            $this->label('Items in a row: start, centre, end and between'),
            ...array_map($row, ['start', 'center', 'end', 'between']),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function gridBlocks(): array
    {
        $cell = fn (int $desktop, ?int $tablet = null, int $mobile = 1, string $colour = '#E0E7FF', array $settings = [], string $text = ''): array => Blocks::column([
            Blocks::group([Blocks::text("<p><strong>{$desktop}</strong> of 12{$text}</p>")], $this->panel($colour)),
        ], $desktop, $tablet, $mobile, $settings);
        $long = '<br>This cell is taller than its neighbours, because it holds more text than they do. Resize the window to see it change.';

        return [
            $this->intro('<h1>Grid</h1><p>A Grid has up to twelve columns. Each Grid column says how many of them it takes up on a phone, a tablet and a desktop.</p>'),
            $this->label('Equal columns'),
            Blocks::grid([$cell(6), $cell(6)], Blocks::padding('grid', 2)),
            Blocks::grid([$cell(4), $cell(4), $cell(4)], Blocks::padding('grid', 2)),
            Blocks::grid([$cell(3, 6), $cell(3, 6), $cell(3, 6), $cell(3, 6)], Blocks::padding('grid', 2)),
            $this->label('Uneven columns'),
            Blocks::grid([$cell(8, colour: '#DCFCE7'), $cell(4, colour: '#DCFCE7')], Blocks::padding('grid', 2)),
            Blocks::grid([$cell(3, colour: '#DCFCE7'), $cell(6, colour: '#DCFCE7'), $cell(3, colour: '#DCFCE7')], Blocks::padding('grid', 2)),
            $this->label('Two columns on a phone, four on a desktop'),
            Blocks::grid([$cell(3, 3, 6, '#FEF3C7'), $cell(3, 3, 6, '#FEF3C7'), $cell(3, 3, 6, '#FEF3C7'), $cell(3, 3, 6, '#FEF3C7')], ['mobile_columns' => 'grid-cols-12', 'gap' => 'gap-4'] + Blocks::padding('grid', 2)),
            $this->label('Vertical alignment: top, centre, and one column that differs'),
            Blocks::grid([$cell(6, colour: '#FCE7F3', text: $long), $cell(6, colour: '#FCE7F3')], ['alignment' => 'start'] + Blocks::padding('grid', 2)),
            Blocks::grid([$cell(6, colour: '#FCE7F3', text: $long), $cell(6, colour: '#FCE7F3')], ['alignment' => 'center'] + Blocks::padding('grid', 2)),
            Blocks::grid([$cell(4, colour: '#FCE7F3', text: $long), $cell(4, colour: '#FCE7F3'), $cell(4, colour: '#FCE7F3', settings: ['alignment' => 'center'])], Blocks::padding('grid', 2)),
            $this->label('Any block can go into a column'),
            Blocks::grid([
                Blocks::column([Blocks::text('<h3>Text and an accordion</h3><p>Several blocks can share a column.</p>'), Blocks::accordion([['A question in a column', '<p>And its answer.</p>'], ['Another question', '<p>And another answer.</p>']], ['accordion_heading_level' => 'h4'])], 5),
                Blocks::column([Blocks::postsArchive('category', 'Latest guides', category: DemoContent::category('guides'), count: 2, settings: ['posts_archive_layout' => 'vertical'] + Blocks::padding('posts_archive'))], 7),
            ], ['gap' => 'gap-12']),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function galleryBlocks(): array
    {
        return [
            $this->intro('<h1>Gallery</h1><p>The same images can be shown as a grid or as a carousel.</p>'),
            Blocks::gallery(['ocean', 'forest', 'sunset', 'dusk', 'sand', 'slate'], 'Grid', '<p>Six wide images.</p>'),
            Blocks::gallery(['ocean', 'portrait-coral', 'square', 'panorama'], 'Carousel', '<p>Wide, tall and square images fit into the same frame.</p>', ['gallery_presentation' => 'carousel', 'gallery_show_controls' => true, 'gallery_show_indicators' => true]),
            Blocks::gallery(['sunset', 'dusk', 'slate'], 'Carousel without arrows', null, ['gallery_presentation' => 'carousel', 'gallery_show_controls' => false, 'gallery_show_indicators' => true]),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function accordionBlocks(): array
    {
        return [
            $this->intro('<h1>Accordion</h1><p>One item is open at a time.</p>'),
            Blocks::accordion([
                ['Plain text', '<p>An answer can be a single sentence.</p>'],
                ['Formatted text', '<p>It can also hold <strong>bold</strong> and <em>italic</em> words and a <a href="/blog">link</a>.</p><ul><li>One</li><li>Two</li><li>Three</li></ul>'],
                ['A long title that wraps over more than one line on a small screen, to show how the arrow behaves', '<p>The arrow stays on the right.</p>'],
                ['A long answer', DemoText::section('reading')],
            ]),
            $this->label('In a narrow column'),
            Blocks::accordion([
                ['First question', '<p>First answer.</p>'],
                ['Second question', '<p>Second answer.</p>'],
            ], ['accordion_html_classes' => 'max-w-3xl']),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function postsArchiveBlocks(): array
    {
        return [
            $this->intro('<h1>Posts Archive</h1><p>Lists posts as cards. Drafts, scheduled and expired posts never appear.</p>'),
            Blocks::postsArchive('selected', 'Selected posts', '<p>In the order the editor chose. A draft was selected as well, and is left out.</p>', posts: [
                DemoContent::post('a-deliberately-long-title'),
                DemoContent::post('hidden-draft'),
                DemoContent::post('a-note-without-a-cover'),
                DemoContent::post('a-post-without-an-excerpt'),
            ]),
            Blocks::postsArchive('category', 'Newest in News', '<p>Includes the subcategories Product updates and Releases.</p>', category: DemoContent::category('news'), count: 6),
            Blocks::postsArchive('featured', 'Featured posts', '<p>Posts with a star in the admin listing.</p>', count: 3),
            Blocks::postsArchive('category', 'Vertical list', '<p>One card per row, for narrow places.</p>', category: DemoContent::category('events'), count: 2, settings: ['posts_archive_layout' => 'vertical', 'posts_archive_html_classes' => 'max-w-3xl']),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function productTourBlocks(): array
    {
        $section = ['banner_html_classes' => self::SECTION];

        return [
            Blocks::banner(['banner_surtitle' => 'Product tour', 'banner_title' => 'From an empty page to a finished one', 'banner_subtitle' => 'Four steps, about ten minutes', 'banner_preset' => 'hero', 'banner_heading_level' => 'h1', 'banner_content_alignment' => 'center'], [
                Blocks::button('Start with step one', '#write', ['style' => 'primary', 'radius' => 'full', 'icon_key' => 'lucide:chevron-down', 'icon_position' => 'right']),
            ], gradient: ['#312E81', '#7C3AED']),
            Blocks::banner($section + ['banner_surtitle' => 'Step 1', 'banner_title' => 'Write the text', 'banner_description' => '<p>Begin with words. Headings, lists and quotes are one click away, and the preview shows the page as visitors will see it.</p>', 'banner_anchor' => 'write'], sideImage: 'ocean'),
            Blocks::banner($section + ['banner_surtitle' => 'Step 2', 'banner_title' => 'Add images', 'banner_description' => '<p>Choose a picture from the library and pick the part that matters. Every screen size gets a crop that fits.</p>', 'banner_image_position' => 'left'], sideImage: 'sunset'),
            Blocks::banner($section + ['banner_surtitle' => 'Step 3', 'banner_title' => 'Arrange the page', 'banner_description' => '<p>Put blocks into columns and groups. Move them around until the story reads well from top to bottom.</p>'], sideImage: 'sand'),
            Blocks::group([
                Blocks::text('<h2>Step 4: publish</h2><p>Press the button, or choose a date and let the site do it for you.</p>'),
            ], ['group_background_mode' => 'solid', 'group_background_color' => '#0F172A', 'group_text_theme' => 'light', 'group_margin_top' => 'mt-12'] + Blocks::padding('group', 12, 12)),
            Blocks::gallery(['ocean', 'sunset', 'dusk'], 'What others have made', null, ['gallery_html_classes' => self::SECTION] + Blocks::padding('gallery', 12, 4)),
            Blocks::accordion([
                ['Do I need to know how to code?', '<p>No. If you can write an email, you can build a page.</p>'],
                ['Can I undo a mistake?', '<p>Yes. Every save is a revision you can return to.</p>'],
            ], ['accordion_html_classes' => 'max-w-3xl'] + Blocks::padding('accordion', 12, 4)),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function campaignBlocks(): array
    {
        $tile = static fn (string $title, string $image): array => Blocks::column([
            Blocks::banner(['banner_title' => $title, 'banner_heading_level' => 'h3', 'banner_border_radius' => '2xl'], [Blocks::button('Read more', '/blog', ['style' => 'link'])], backgroundImage: $image),
        ], 4);

        return [
            Blocks::banner(['banner_surtitle' => 'One week only', 'banner_title' => 'The big spring clean', 'banner_subtitle' => 'A page without a header or a footer, for a single message', 'banner_preset' => 'hero', 'banner_heading_level' => 'h1', 'banner_content_alignment' => 'center'], [
                Blocks::button('Join in', DemoContent::page('contact'), ['style' => 'primary', 'radius' => 'full', 'icon_key' => 'lucide:sparkles']),
                Blocks::button('Back to the site', '/', ['style' => 'link']),
            ], backgroundImage: 'dusk'),
            Blocks::grid([$tile('Tidy your drafts', 'ocean'), $tile('Rename your images', 'forest'), $tile('Retire old pages', 'sand')], ['html_classes' => self::SECTION] + Blocks::padding('grid', 12, 4)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function card(string $title, string $text): array
    {
        return Blocks::column([Blocks::group([Blocks::text("<h3>{$title}</h3><p>{$text}</p>")], $this->panel('#F1F5F9'))], 4);
    }

    /**
     * @return array<string, mixed>
     */
    private function label(string $text): array
    {
        return Blocks::group([Blocks::text("<h2>{$text}</h2>")], ['group_padding_top' => 'pt-12', 'group_padding_bottom' => 'pb-4']);
    }

    /**
     * Wrap the opening rich text in a Group because Rich text has no spacing controls.
     *
     * @return array<string, mixed>
     */
    private function intro(string $html): array
    {
        return Blocks::group([Blocks::text($html)], Blocks::padding('group', 12));
    }

    /**
     * @return array<string, string>
     */
    private function panel(string $colour): array
    {
        return ['group_background_mode' => 'solid', 'group_background_color' => $colour, 'group_border_radius' => 'xl'] + Blocks::padding('group', 6, 6);
    }

    /**
     * @param  callable(): list<array<string, mixed>>  $blocks  Built only when the Page is created.
     * @param  array<string, mixed>  $fields
     */
    private function page(string $slug, string $title, callable $blocks, array $fields = [], ?string $parent = null): void
    {
        if (DemoContent::exists(Page::class, $slug)) {
            return;
        }

        $this->pages->create($fields + [
            'title' => ['en' => $title],
            'slug' => ['en' => $slug],
            'published' => true,
            'parent_id' => $parent ? DemoContent::page($parent)->getKey() : null,
            'languages' => DemoContent::languages(),
            'blocks' => $blocks(),
        ]);
    }
}
