import 'package:flutter/material.dart';

import '../shop.dart';
import '../theme/app_theme.dart';
import 'carousel.dart';

class HeroBanner extends StatelessWidget {
  const HeroBanner({super.key, required this.banners, required this.open});
  final List banners;
  final ValueChanged<String> open;
  @override
  Widget build(BuildContext context) {
    final defaults = banners.isEmpty;
    return AspectRatio(
      aspectRatio: defaults ? 2.38 : 1.32,
      child: ShopCarousel(
        interval: const Duration(milliseconds: 5500),
        dots: true,
        children: [
          for (int i = 0; i < (defaults ? 5 : banners.length); i++)
            Builder(
              builder: (_) {
                final Json b = defaults ? {} : banners[i];
                final fallback = Image.asset(
                  'assets/images/banner${i % 5 + 1}.jpg',
                  fit: BoxFit.cover,
                );
                final String? link = b['link'];
                return Semantics(
                  label: b['title'] ?? 'NBC collection',
                  child: InkWell(
                    onTap: link == null || link.isEmpty
                        ? null
                        : () => open(link),
                    child: Stack(
                      fit: StackFit.expand,
                      children: [
                        photo(
                          b['image'],
                          fit: BoxFit.cover,
                          fallback: fallback,
                        ),
                        const DecoratedBox(
                          decoration: BoxDecoration(
                            gradient: LinearGradient(
                              begin: Alignment.topCenter,
                              end: Alignment.bottomCenter,
                              colors: [Colors.transparent, Colors.white],
                              stops: [.72, 1],
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
        ],
      ),
    );
  }
}

class BrandSlider extends StatelessWidget {
  const BrandSlider({
    super.key,
    required this.brands,
    required this.open,
    this.background,
  });
  final List brands;
  final String? background;
  final ValueChanged<String> open;
  static const logos = {
    'misumi': 'misumi',
    'natures-secrets': 'nature-secrets',
    'natures-secret': 'nature-secrets',
    'panda-baby': 'panda-baby',
    'selfie': 'selfie',
    'elithe': 'elithe',
    'champion': 'champion',
    'mydoc': 'mydoc',
    'chandi-panda': 'chandi-panda',
  };
  @override
  Widget build(BuildContext context) => Container(
    margin: const EdgeInsets.all(18),
    clipBehavior: Clip.antiAlias,
    decoration: BoxDecoration(
      borderRadius: BorderRadius.circular(18),
      color: pale,
    ),
    child: Stack(
      children: [
        if (background != null)
          Positioned.fill(
            child: photo(
              background,
              fit: BoxFit.cover,
              fallback: const SizedBox.shrink(),
            ),
          ),
        Column(
          children: [
            const SizedBox(height: 30),
            const Text('Our trusted Brands', style: heading),
            const SizedBox(height: 14),
            SizedBox(
              height: 90,
              child: ShopCarousel(
                fraction: 1 / (brands.length.clamp(1, 3)),
                interval: const Duration(milliseconds: 3200),
                children: [
                  for (final b in brands)
                    InkWell(
                      onTap: () => open(b['link']),
                      child: Padding(
                        padding: const EdgeInsets.all(12),
                        child: Semantics(
                          label: b['name'],
                          child: photo(
                            b['image'],
                            fallback: logos.containsKey(b['slug'])
                                ? Image.asset(
                                    "assets/images/${logos[b['slug']]}-logo.png",
                                  )
                                : Center(
                                    child: Text(
                                      b['name'],
                                      textAlign: TextAlign.center,
                                      style: const TextStyle(
                                        fontWeight: FontWeight.bold,
                                        color: green,
                                      ),
                                    ),
                                  ),
                          ),
                        ),
                      ),
                    ),
                ],
              ),
            ),
            const SizedBox(height: 18),
          ],
        ),
      ],
    ),
  );
}

class StorySection extends StatelessWidget {
  const StorySection({super.key, required this.story, required this.open});
  final Json story;
  final ValueChanged<String> open;
  @override
  Widget build(BuildContext context) {
    final String? video = switch (story['media_type']) {
      'youtube' => story['youtube_url'],
      'video' => story['video_url'],
      _ => null,
    };
    final String? link = story['button_url'];
    return Card(
      color: Colors.white,
      surfaceTintColor: Colors.transparent,
      shadowColor: Colors.black26,
      elevation: 4,
      margin: const EdgeInsets.symmetric(horizontal: 18, vertical: 28),
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (story['image_url'] != null || video != null)
              ClipRRect(
                borderRadius: BorderRadius.circular(16),
                child: AspectRatio(
                  aspectRatio: 16 / 9,
                  child: Stack(
                    fit: StackFit.expand,
                    children: [
                      Semantics(
                        label: story['image_alt'],
                        child: photo(story['image_url'], fit: BoxFit.cover),
                      ),
                      if (video != null)
                        Center(
                          child: IconButton.filled(
                            tooltip: 'Play video',
                            onPressed: () => open(video),
                            icon: const Icon(Icons.play_arrow, size: 32),
                          ),
                        ),
                    ],
                  ),
                ),
              ),
            const SizedBox(height: 16),
            if (story['eyebrow'] != null)
              Text(
                story['eyebrow'],
                style: const TextStyle(
                  color: Color(0xff568524),
                  fontWeight: FontWeight.w600,
                ),
              ),
            const SizedBox(height: 8),
            Text(
              story['title'] ?? '',
              style: heading.copyWith(fontSize: 29, height: 1.05),
            ),
            if (story['title_highlight'] != null)
              Text(
                story['title_highlight'],
                style: const TextStyle(
                  fontSize: 27,
                  fontStyle: FontStyle.italic,
                  fontFamily: 'serif',
                  color: green,
                ),
              ),
            const SizedBox(height: 12),
            Text(
              story['description'] ?? '',
              style: const TextStyle(height: 1.6, color: Color(0xff606060)),
            ),
            if (link != null && link.isNotEmpty)
              Align(
                alignment: Alignment.centerLeft,
                child: TextButton.icon(
                  onPressed: () => open(link),
                  icon: const Icon(Icons.arrow_circle_right, color: lightGreen),
                  label: Text(story['button_text'] ?? 'Learn more'),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class CategorySlider extends StatelessWidget {
  const CategorySlider({super.key, required this.items, required this.open});
  final List items;
  final ValueChanged<String> open;
  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.fromLTRB(18, 34, 0, 0),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text('Discover your daily care ritual', style: heading),
        TextButton(
          onPressed: () => open('/shop'),
          child: const Text('View all categories →'),
        ),
        SizedBox(
          height: 260,
          child: ShopCarousel(
            fraction: items.length == 1 ? 1 : .8,
            arrows: true,
            children: [
              for (final item in items)
                InkWell(
                  onTap: () => open(item['link']),
                  child: Padding(
                    padding: const EdgeInsets.only(right: 16),
                    child: Column(
                      children: [
                        Container(
                          height: 200,
                          width: double.infinity,
                          clipBehavior: Clip.antiAlias,
                          decoration: BoxDecoration(
                            color: pale,
                            borderRadius: BorderRadius.circular(16),
                          ),
                          child: photo(item['image'], fit: BoxFit.cover),
                        ),
                        const SizedBox(height: 12),
                        Text(
                          item['name'],
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: heading.copyWith(fontSize: 16),
                        ),
                      ],
                    ),
                  ),
                ),
            ],
          ),
        ),
      ],
    ),
  );
}
