const images = {
  "1086940/header.jpg": "/images/steam/1086940-header.webp",
  "1086940/library_hero.jpg": "/images/steam/1086940-library_hero.webp",
  "1091500/header.jpg": "/images/steam/1091500-header.webp",
  "1091500/library_hero.jpg": "/images/steam/1091500-library_hero.webp",
  "1245620/header.jpg": "/images/steam/1245620-header.webp",
  "1245620/library_hero.jpg": "/images/steam/1245620-library_hero.webp",
  "292030/header.jpg": "/images/steam/292030-header.webp",
  "292030/library_hero.jpg": "/images/steam/292030-library_hero.webp"
}

export function optimizeImage(url) {
    if (typeof url !== 'string') return url

    const match = url.match(
        /steam\/apps\/(\d+\/(?:header|library_hero)\.jpg)/
    )

    return match && images[match[1]]
        ? images[match[1]]
        : url
}
