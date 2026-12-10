# Approval Arcade - HTML5 Game Portal (PHP + MySQL)

## Install (5 minutes)
1. Upload everything in this folder to your hosting (`public_html` ya kisi bhi domain / subfolder mein) aur ek khali MySQL database banayen.
2. Browser mein `https://aap-ka-domain.com/install/` kholen, database ki details, site name aur admin username/password likhen -> **Install now**.
3. Install hotay hi **120 games**, 3 articles aur pages (About, Contact, Privacy, Terms, DMCA) publish ho jati hain.
4. Admin panel: `https://aap-ka-domain.com/admin/`. Dashboard se "Delete install folder" dabayen.

Requirements: PHP 7.4+ (8.x best), MySQL/MariaDB, extensions `pdo_mysql`, `mbstring` (aur live fetch ke liye `curl`). Apache + `mod_rewrite` (`.htaccess` included).
Nginx ho to:
```
location / { try_files $uri $uri/ /index.php?$query_string; }
location ~ \.php$ { include fastcgi_params; fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name; fastcgi_pass unix:/run/php/php-fpm.sock; }
location ~ ^/(includes|data)/ { deny all; }
location ~ ^/uploads/.*\.php$ { deny all; }
location = /config.php { deny all; }
```

## URLs
`/` home · `/games` · `/game/game-name` · `/category/puzzles` · `/blog` · `/blog/article-slug` · `/about-us` · `/privacy-policy` · `/contact-us` · `/terms-of-service` · `/dmca` · `/sitemap.xml`  (koi `.html` nahi)

## Admin panel (`/admin/`)
- **Fetch Games**: source chunen (Built-in catalog / GameMonetize / GameDistribution / GamePix), tadaad (20-100) -> *Fetch Games* -> ~50 random nayi games list hoti hain -> *Select all* -> **Install & Publish**. Har game khud apni category mein jati hai (nayi category khud ban jati hai) aur foran publish ho jati hai.
  Built-in catalog mein **2,445 games** hain (120 install ke saath publish, baqi 2,325 fetch ke liye) - ye offline kaam karta hai.
- **Games**: search/filter, bulk publish / hide / delete / category move, add/edit (name, description, image URL ya upload, game URL, category).
- **Blog Articles**: title, slug, summary, image, HTML content box (toolbar ke saath), draft/publish.
- **Pages**: About / Privacy / Terms / Contact / DMCA - sab editable; naye pages bhi ban sakte hain. Footer links khud lag jate hain.
- **Ads & Code**: `head.txt` (AdSense / Analytics / verification code), `ads.txt`, aur 5 manual ad slots.
- **Settings**: site name, logo, favicon, rang, SEO, GameMonetize Publisher ID, GamePix SID, admin password.
- **Tools & Sitemap**: "Generate sitemap & links" button (robots.txt + sitemap URL).

## AdSense ke liye checklist (koi script approval guarantee nahi kar sakta)
- Apna domain + HTTPS; About, Contact, Privacy Policy, Terms pehle se maujood hain - unmein apni asal email/details likhen.
- Apne khud ke 15-30 acche articles likhen (blog section is liye hai); sirf games embed karne se "thin content" ka risk hota hai.
- Apne GameMonetize / GamePix publisher ID Settings mein lagayen taake game ads ki kamai aap ko mile.
- AdSense code `Admin > Ads & Code > head.txt` mein paste karen; `ads.txt` wahin se save hota hai.
- EU/UK visitors ke liye AdSense ka consent (CMP) message on karen.
- Privacy/Terms templates sirf starting point hain, qanooni mashwara nahi.

## Note
Games third-party servers se iframe mein load hoti hain; kisi game ka URL kabhi band ho jaye to Admin > Games se usay hide/delete karen.
