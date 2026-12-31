<?php

namespace Etdv\Wcms\Database\Seeders\Support;

use InvalidArgumentException;

final class DemoText
{
    public static function article(string $opening, string ...$sections): string
    {
        return '<p>'.$opening.'</p>'.implode('', array_map(self::section(...), $sections));
    }

    public static function section(string $name): string
    {
        return match ($name) {
            'reading' => <<<'HTML'
                <h2>Start with the reader</h2>
                <p>Most visitors arrive with one question in mind. They scan the first screen, decide whether the page can answer it, and leave if it looks like hard work. A clear heading and a short opening paragraph do more for them than any decoration.</p>
                <p>Write the first paragraph last. By then you know what the page says, and you can put the most useful sentence at the top. If the page only had room for that one sentence, would it still help somebody?</p>
                <ul><li>Say what the page is about in the heading.</li><li>Give the answer before the background.</li><li>Keep one idea in each paragraph.</li></ul>
                <p>None of this is new. Newspapers have worked this way for more than a century, because their readers have always been in a hurry.</p>
                HTML,
            'layout' => <<<'HTML'
                <h2>Give the layout room to breathe</h2>
                <p>White space is not empty. It tells the reader which things belong together and where one thought ends. When a page feels crowded, the cure is rarely a smaller font. It is usually one section less.</p>
                <h3>Columns are a tool, not a goal</h3>
                <p>Three columns look tidy in a sketch, but they only work when each one holds a similar amount of text. If one column runs twice as long as its neighbours, try a wide column with a narrow one beside it instead.</p>
                <p>Check the same page on a phone before you publish. Columns stack there, so the order matters: whatever sits on the left on a desktop comes first on a small screen.</p>
                <blockquote>Good layout is invisible. You notice the story, not the grid it hangs on.</blockquote>
                <p>We print that line and hang it above the desk of everyone who joins the design team.</p>
                HTML,
            'images' => '<h2>Choose images that do some work</h2>'
                .'<p>A picture earns its place when it shows something the text cannot. A photo of the actual room beats a stock photo of a nicer room, and a simple diagram often beats both.</p>'
                .DemoMedia::inline('panorama')
                .'<p>Wide images suit openings and pauses between sections. Tall images work better beside text, where they do not push the next paragraph off the screen.</p>'
                .'<h3>Remember the alternative text</h3>'
                .'<p>Describe what matters in the image, in one sentence, for someone who cannot see it. If the image is only decoration, leave the description empty and screen readers will skip it.</p>',
            'steps' => <<<'HTML'
                <h2>How we work, step by step</h2>
                <p>Every change goes through the same five steps. They take an afternoon for something small and two or three weeks for something large, but we do not skip any of them.</p>
                <ol><li><strong>Listen.</strong> We collect questions from support and sort them by how often they come up.</li><li><strong>Sketch.</strong> Two people draw the idea separately, then compare.</li><li><strong>Build.</strong> The first version is small enough to throw away.</li><li><strong>Test.</strong> Five people try it while we watch and take notes.</li><li><strong>Publish.</strong> We write the release note before we press the button.</li></ol>
                <p>The fourth step is the one we were most tempted to drop. It is also the one that has saved us the most work, because people never use a page quite the way we imagined.</p>
                HTML,
            'numbers' => <<<'HTML'
                <h2>What changed in numbers</h2>
                <p>We compared the four weeks before the change with the four weeks after it. The sample is small, so treat these figures as a hint and not as proof.</p>
                <ul><li>Pages load in <strong>1.2 seconds</strong> on a slow connection, down from 2.9.</li><li>Editors publish a post in <strong>11 minutes</strong> on average, down from 19.</li><li>Support questions about layout fell by <strong>a third</strong>.</li></ul>
                <p>The second number surprised us. We expected the new preview to save time, but we did not expect it to change how people write. Several editors told us they now compose directly in the editor and no longer paste from a document.</p>
                HTML,
            'code' => <<<'HTML'
                <h2>For developers</h2>
                <p>Rendering stays simple. The template prints the body first and the block editor after it, so an article can end with a gallery, a call to action or a list of related posts.</p>
                <pre><code>$post = $posts-&gt;forSlug($slug);

                return view('post-detail', [
                    'post' =&gt; $post,
                ]);</code></pre>
                <p>Use <code>publicUrl()</code> when you link to a post. It returns <code>null</code> for drafts and for posts outside their publication dates, so you cannot link to something visitors are not allowed to see.</p>
                HTML,
            'questions' => <<<'HTML'
                <h2>Questions we hear often</h2>
                <h3>Can I change it later?</h3>
                <p>Yes. Every save creates a revision, and you can compare any two of them side by side. Restoring an old one creates a new revision as well, so nothing is ever lost.</p>
                <h3>What happens to old links?</h3>
                <p>When a slug changes, the old address keeps working and sends visitors to the new one. Search engines follow along within a few days.</p>
                <h3>Who can publish?</h3>
                <p>Anyone with a publisher account. Everyone else can prepare a draft and ask for a review.</p>
                HTML,
            'closing' => <<<'HTML'
                <h2>What comes next</h2>
                <p>This is a first step, and some parts are still rough. Over the next few months we will look at how people use it, remove what nobody needs and polish what they use every day.</p>
                <p>If something is unclear, or if you have found a better way to do it, <a href="/contact">write to us</a>. We read every message, and the best ideas on our list came from readers.</p>
                <hr>
                <p><em>Thank you to everyone who tested the early versions and told us, kindly and in detail, what was wrong with them.</em></p>
                HTML,
            default => throw new InvalidArgumentException("Unknown demo section [{$name}]."),
        };
    }

    public static function styleGuide(): string
    {
        return '<p>This post uses every element the rich-text editor offers, so you can check them all in one place. The first paragraph is plain text with <strong>bold</strong>, <em>italic</em>, <u>underlined</u> and <s>struck-through</s> words, a <a href="/blog">link inside the site</a> and <a href="https://example.com" target="_blank" rel="noopener noreferrer">one that opens in a new tab</a>.</p>'
            .'<h2>Heading level 2</h2><p>Body text follows each heading, because a heading is only as good as the space around it. Two or three lines are enough to judge the distance between the title and the paragraph below it, and to see how the lines wrap at different widths.</p>'
            .'<h3>Heading level 3</h3><p>Smaller headings divide a long section into parts that can be read on their own.</p>'
            .'<h4>Heading level 4</h4><p>Use this level sparingly.</p><h5>Heading level 5</h5><p>And this one hardly ever.</p><h6>Heading level 6</h6><p>The smallest heading of all.</p>'
            .'<h2>Lists</h2><ul><li>A short item</li><li>A longer item that runs over the end of the line, so you can see whether the second line starts below the text or below the bullet</li><li>A last item</li></ul>'
            .'<ol><li>First, open the editor.</li><li>Then write something worth reading.</li><li>Finally, publish it.</li></ol>'
            .'<h2>Quotes, code and formulas</h2><blockquote>A quote stands apart from the text around it. It may run over several lines, and it should still be easy to tell where it begins and ends.</blockquote>'
            .'<p>Inline code such as <code>php artisan db:seed</code> sits in the middle of a sentence.</p><pre><code>php artisan migrate'."\n".'php artisan db:seed'."\n".'php artisan serve</code></pre>'
            .'<p>Water is H<sub>2</sub>O, and a square metre is written m<sup>2</sup>.</p><hr>'
            .'<h2>Alignment</h2><p style="text-align: left;">This paragraph is aligned to the left.</p><p style="text-align: center;">This paragraph is centred.</p><p style="text-align: right;">This paragraph is aligned to the right.</p>'
            .'<h2>Images</h2><p>A centred image at full width:</p>'.DemoMedia::inline('ocean')
            .'<p>A small image on the left:</p>'.DemoMedia::inline('square', 'left', 280)
            .'<p>And a tall one on the right:</p>'.DemoMedia::inline('portrait-mint', 'right', 240)
            .'<p>The text continues below the images, as it would in a normal article.</p>';
    }

    public static function vietnameseArticle(string $opening): string
    {
        return '<p>'.$opening.'</p>'.<<<'HTML'
            <h2>Bắt đầu từ người đọc</h2>
            <p>Hầu hết khách truy cập đều mang theo một câu hỏi. Họ lướt qua màn hình đầu tiên, quyết định xem trang có trả lời được câu hỏi đó hay không, rồi rời đi nếu thấy quá khó đọc. Một tiêu đề rõ ràng và một đoạn mở đầu ngắn gọn giúp họ nhiều hơn mọi chi tiết trang trí.</p>
            <ul><li>Nêu chủ đề ngay trong tiêu đề.</li><li>Đưa ra câu trả lời trước phần giải thích.</li><li>Mỗi đoạn văn chỉ nên có một ý.</li></ul>
            <h2>Bố cục cần khoảng trống</h2>
            <p>Khoảng trắng không phải là phần thừa. Nó cho người đọc biết những nội dung nào thuộc về nhau và một ý kết thúc ở đâu. Khi trang có vẻ chật chội, cách khắc phục thường là bớt đi một phần nội dung.</p>
            <blockquote>Bố cục tốt là bố cục không ai để ý. Người đọc chỉ thấy câu chuyện.</blockquote>
            <h2>Bước tiếp theo</h2>
            <p>Đây mới chỉ là khởi đầu. Trong vài tháng tới, chúng tôi sẽ theo dõi cách mọi người sử dụng, bỏ đi những gì không cần thiết và hoàn thiện những gì được dùng hằng ngày.</p>
            HTML;
    }
}
