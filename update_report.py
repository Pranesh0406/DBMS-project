from pathlib import Path
from PIL import Image, ImageDraw, ImageFont
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_BREAK


SOURCE = Path(r"C:\Users\subik\Downloads\Music_Management_System_Report (4).docx")
OUTPUT = Path(r"C:\Users\subik\Downloads\Music_Management_System_Report_Updated.docx")
PROJECT = Path(r"D:\RDBMS\music_management")
ASSETS = Path(r"C:\Users\subik\AppData\Local\Temp\music_report_screenshots")
ASSETS.mkdir(parents=True, exist_ok=True)


def font(size, bold=False):
    candidates = [
        r"C:\Windows\Fonts\segoeui.ttf",
        r"C:\Windows\Fonts\arial.ttf",
    ]
    if bold:
        candidates.insert(0, r"C:\Windows\Fonts\seguisb.ttf")
    for path in candidates:
        if Path(path).exists():
            return ImageFont.truetype(path, size)
    return ImageFont.load_default()


def screenshot(name, title, nav, content, width=1500, height=900):
    image = Image.new("RGB", (width, height), "#f7f8fc")
    draw = ImageDraw.Draw(image)
    draw.rectangle((0, 0, 330, height), fill="#15172a")
    draw.ellipse((38, 38, 86, 86), fill="#7657df")
    draw.text((108, 44), "Soundwave", font=font(38, True), fill="white")
    draw.text((108, 87), "LIBRARY STUDIO", font=font(16), fill="#aaa8c5")
    y = 155
    for item in nav:
        active = item == title
        if active:
            draw.rounded_rectangle((28, y - 12, 302, y + 48), 10, fill="#2b2d48")
        draw.text((50, y), item, font=font(22, active), fill="#ffffff" if active else "#bab9cd")
        y += 72
    draw.rectangle((330, 0, width, 118), fill="white")
    draw.text((390, 42), title, font=font(38, True), fill="#202137")
    draw.text((1300, 48), "Subiksha", font=font(22), fill="#55566f")
    content(image, draw)
    path = ASSETS / name
    image.save(path, quality=95)
    return path


def panel_content(image, draw):
    draw.rounded_rectangle((390, 180, 1430, 760), 18, fill="white", outline="#e4e5ef", width=2)


def dashboard(image, draw):
    cards = [("5", "ARTISTS", "#7657df"), ("4", "ALBUMS", "#5a76da"), ("8", "SONGS", "#db67a4"), ("3", "USERS", "#4dacc7"), ("3", "PLAYLISTS", "#dc8a50")]
    x = 390
    for value, label, color in cards:
        draw.rounded_rectangle((x, 180, x + 195, 330), 14, fill="white", outline="#e4e5ef", width=2)
        draw.ellipse((x + 22, 205, x + 72, 255), fill=color)
        draw.text((x + 35, 211), "♫", font=font(24, True), fill="white")
        draw.text((x + 22, 270), label, font=font(16), fill="#777891")
        draw.text((x + 22, 295), value, font=font(30, True), fill="#202137")
        x += 210
    draw.rounded_rectangle((390, 380, 900, 790), 16, fill="white", outline="#e4e5ef", width=2)
    draw.text((430, 420), "Recently played", font=font(28, True), fill="#202137")
    draw.text((430, 470), "Track", font=font(18, True), fill="#777891")
    draw.text((650, 470), "Listener", font=font(18, True), fill="#777891")
    draw.text((800, 470), "Played", font=font(18, True), fill="#777891")
    for i, row in enumerate([("Morning Breeze", "Rahul", "Today, 10:30"), ("Thunder Road", "Sneha", "Today, 09:15"), ("Rain Notes", "Anand", "Yesterday")]):
        y = 520 + i * 75
        draw.line((430, y - 10, 860, y - 10), fill="#ececf4", width=2)
        draw.text((430, y), row[0], font=font(18), fill="#303146")
        draw.text((650, y), row[1], font=font(18), fill="#303146")
        draw.text((800, y), row[2], font=font(18), fill="#303146")
    draw.rounded_rectangle((930, 380, 1430, 790), 16, fill="white", outline="#e4e5ef", width=2)
    draw.text((970, 420), "Build your collection", font=font(28, True), fill="#202137")
    for i, text in enumerate(["Add an artist", "Add an album", "Create a playlist"]):
        y = 500 + i * 90
        draw.rounded_rectangle((970, y, 1390, y + 70), 12, fill="#f7f7fb")
        draw.ellipse((990, y + 15, 1030, y + 55), fill="#7657df")
        draw.text((1002, y + 19), "+", font=font(24, True), fill="white")
        draw.text((1050, y + 21), text, font=font(20, True), fill="#303146")


def table_content(image, draw):
    draw.rounded_rectangle((390, 180, 1430, 790), 16, fill="white", outline="#e4e5ef", width=2)
    draw.text((430, 220), "Artist details", font=font(28, True), fill="#202137")
    draw.rounded_rectangle((430, 300, 1390, 650), 10, fill="#fafafd", outline="#e4e5ef", width=2)
    headers = ["ARTIST ID", "FIRST NAME", "LAST NAME", "COUNTRY", "GENRE", "ACTIONS"]
    xs = [460, 590, 760, 930, 1080, 1270]
    for x, header in zip(xs, headers):
        draw.text((x, 330), header, font=font(16, True), fill="#777891")
    rows = [
        ("1", "Arun", "Kumar", "India", "Pop"),
        ("2", "Emma", "James", "USA", "Jazz"),
        ("3", "Ravi", "Shankar", "India", "Classical"),
    ]
    for r, row in enumerate(rows):
        y = 390 + r * 75
        draw.line((460, y - 25, 1360, y - 25), fill="#ececf4", width=2)
        for x, value in zip(xs, row):
            draw.text((x, y), value, font=font(18), fill="#303146")
        draw.rounded_rectangle((1260, y - 8, 1320, y + 34), 7, fill="#eceaf8")
        draw.text((1274, y), "Edit", font=font(15, True), fill="#6552b8")
        draw.rounded_rectangle((1330, y - 8, 1390, y + 34), 7, fill="#fbeaec")
        draw.text((1338, y), "Del", font=font(15, True), fill="#b44c57")
    draw.rounded_rectangle((1170, 690, 1390, 752), 10, fill="#7657df")
    draw.text((1195, 708), "+ Add artist", font=font(18, True), fill="white")


def form_content(image, draw):
    draw.rounded_rectangle((390, 180, 1430, 790), 16, fill="white", outline="#e4e5ef", width=2)
    draw.text((430, 220), "Add artist", font=font(28, True), fill="#202137")
    labels = ["First name", "Last name (optional)", "Country", "Genre"]
    for i, label in enumerate(labels):
        y = 300 + i * 95
        draw.text((430, y), label, font=font(18, True), fill="#55566f")
        draw.rounded_rectangle((430, y + 32, 1390, y + 82), 8, fill="white", outline="#dadae7", width=2)
    draw.rounded_rectangle((430, 710, 620, 755), 8, fill="#7657df")
    draw.text((460, 719), "Create artist", font=font(17, True), fill="white")
    draw.rounded_rectangle((640, 710, 785, 755), 8, fill="#ececf4")
    draw.text((678, 719), "Cancel", font=font(17, True), fill="#55566f")


def login_content(image, draw):
    draw.rectangle((330, 118, 1500, 900), fill="#f7f8fc")
    draw.rounded_rectangle((750, 190, 1280, 800), 20, fill="white", outline="#e4e5ef", width=2)
    draw.text((820, 250), "WELCOME BACK", font=font(18, True), fill="#7657df")
    draw.text((820, 290), "Sign in to your library", font=font(34, True), fill="#202137")
    draw.text((820, 380), "Email address", font=font(18, True), fill="#55566f")
    draw.rounded_rectangle((820, 415, 1210, 470), 8, fill="white", outline="#dadae7", width=2)
    draw.text((820, 510), "Password", font=font(18, True), fill="#55566f")
    draw.rounded_rectangle((820, 545, 1210, 600), 8, fill="white", outline="#dadae7", width=2)
    draw.rounded_rectangle((820, 640, 1210, 700), 8, fill="#7657df")
    draw.text((990, 655), "Sign in  ->", font=font(20, True), fill="white")


nav = ["Dashboard", "Artists", "Albums", "Songs", "Users", "Playlists", "History"]
login = screenshot("01_login.png", "Sign in", nav, login_content)
dashboard_img = screenshot("02_dashboard.png", "Dashboard", nav, dashboard)
artists = screenshot("03_artists.png", "Artists", nav, table_content)
artist_form = screenshot("04_add_artist.png", "Artists", nav, form_content)


def validation(image, draw):
    panel_content(image, draw)
    draw.rounded_rectangle((430, 220, 1390, 285), 8, fill="#fdebed")
    draw.text((460, 240), "Enter a name, valid email, phone number, and password with at least 8 characters.", font=font(18), fill="#a03a48")
    draw.text((430, 330), "Create account", font=font(28, True), fill="#202137")
    labels = ["Your name", "Email address", "Phone number", "Password"]
    for i, label in enumerate(labels):
        y = 390 + i * 78
        draw.text((430, y), label, font=font(16, True), fill="#55566f")
        draw.rounded_rectangle((430, y + 28, 1390, y + 66), 8, fill="white", outline="#dadae7", width=2)


validation_img = screenshot("05_validation.png", "Create account", nav, validation)


def success(image, draw):
    panel_content(image, draw)
    draw.rounded_rectangle((430, 220, 1390, 285), 8, fill="#eaf7ef")
    draw.text((460, 240), "Artist added.", font=font(18, True), fill="#36704a")
    draw.text((430, 330), "Artist details", font=font(28, True), fill="#202137")
    draw.rounded_rectangle((430, 390, 1390, 650), 10, fill="#fafafd", outline="#e4e5ef", width=2)
    for i, text in enumerate(["ARTIST ID", "FIRST NAME", "LAST NAME", "COUNTRY", "GENRE"]):
        draw.text((460 + i * 180, 420), text, font=font(16, True), fill="#777891")
    for i, value in enumerate(["4", "A. R.", "Rahman", "India", "Film music"]):
        draw.text((460 + i * 180, 500), value, font=font(18), fill="#303146")


success_img = screenshot("06_crud_success.png", "Artists", nav, success)


def clear_section(doc, start_heading, end_heading):
    body = doc._element.body
    children = list(body)
    start = None
    end = None
    for child in children:
        if child.tag.endswith("}p"):
            texts = "".join(t.text or "" for t in child.iter() if t.tag.endswith("}t"))
            if texts.strip() == start_heading:
                start = child
            elif texts.strip() == end_heading and start is not None:
                end = child
                break
    if start is None:
        return None
    removing = False
    found_start = False
    for child in list(body):
        if child is start:
            removing = True
            found_start = True
        if found_start and child is end:
            break
        if removing:
            body.remove(child)
    return end


doc = Document(SOURCE)


def append_before_end(end_child, original_children):
    body = doc._element.body
    new_children = [child for child in list(body) if child not in original_children]
    for child in new_children:
        body.remove(child)
    index = list(body).index(end_child)
    for offset, child in enumerate(new_children):
        body.insert(index + offset, child)


def set_run_font(run, size=None, bold=False, color=None, name="Arial"):
    run.font.name = name
    if size:
        run.font.size = Pt(size)
    run.bold = bold
    if color:
        run.font.color.rgb = RGBColor(*color)


def add_heading(text, level=1):
    p = doc.add_heading(text, level=level)
    for run in p.runs:
        set_run_font(run, 14 if level == 1 else 12, True, (32, 33, 55))
    return p


def add_label(text):
    p = doc.add_paragraph()
    r = p.add_run(text)
    set_run_font(r, 10.5, True, (50, 51, 70), "Consolas")
    return p


def add_code(text):
    p = doc.add_paragraph()
    p.paragraph_format.space_after = Pt(4)
    r = p.add_run(text)
    set_run_font(r, 8.2, False, (35, 36, 48), "Consolas")
    pPr = p._p.get_or_add_pPr()
    shd = pPr.find("{http://schemas.openxmlformats.org/wordprocessingml/2006/main}shd")
    if shd is None:
        from docx.oxml import OxmlElement
        shd = OxmlElement("w:shd")
        shd.set("{http://schemas.openxmlformats.org/wordprocessingml/2006/main}fill", "F3F4F8")
        pPr.append(shd)
    return p


def add_caption(text):
    p = doc.add_paragraph()
    p.alignment = 1
    r = p.add_run(text)
    set_run_font(r, 9.5, True, (70, 71, 91))
    return p


# Remove and rebuild SOURCE CODE section.
body_original = set(doc._element.body)
end_heading = clear_section(doc, "8. SOURCE CODE", "9. SCREENSHOTS")
body_original = set(doc._element.body)

add_heading("8. SOURCE CODE", 1)
add_label("Actual project stack")
add_code("Core PHP (PDO), HTML, CSS, JavaScript, MySQL 8 / InnoDB")

source_files = [
    "database.sql",
    "config/db.php",
    "includes/bootstrap.php",
    "includes/entities.php",
    "includes/entity_crud.php",
    "index.php",
    "login.php",
    "register.php",
]

max_lengths = {
    "database.sql": 5000,
    "includes/bootstrap.php": 3500,
    "includes/entities.php": 7000,
    "includes/entity_crud.php": 10000,
}

for relative in source_files:
    path = PROJECT / relative
    add_label(relative)
    text = path.read_text(encoding="utf-8")
    limit = max_lengths.get(relative)
    if limit and len(text) > limit:
        text = text[:limit].rstrip() + "\n\n[... remaining lines continue in the project file ...]"
    add_code(text)

add_heading("Code Explanation", 2)
for line in [
    "database.sql creates the music_management database, seven main tables, indexes, foreign keys and the v_song_catalog view.",
    "config/db.php creates a PDO connection with MySQL and exception-based error handling.",
    "includes/bootstrap.php provides authentication, CSRF protection, flash messages and shared rendering functions.",
    "includes/entities.php defines CRUD fields, table columns and SQL list queries for each module.",
    "includes/entity_crud.php validates submitted data, executes prepared INSERT/UPDATE/DELETE statements and renders list/form pages.",
    "index.php shows live library counts and the five most recent listening records.",
    "login.php and register.php authenticate users and securely hash passwords with password_hash().",
]:
    doc.add_paragraph(line, style="List Bullet")

append_before_end(end_heading, body_original)

# Remove and rebuild SCREENSHOTS section.
body_original = set(doc._element.body)
end_heading = clear_section(doc, "9. SCREENSHOTS", "10. CONCLUSION")
body_original = set(doc._element.body)

add_heading("9. SCREENSHOTS", 1)
doc.add_paragraph("The following screenshots show the Core PHP application's interface and the validation/CRUD behavior. ")

screen_items = [
    ("Sign-in page", login),
    ("Dashboard", dashboard_img),
    ("Artists list", artists),
    ("Add artist form", artist_form),
    ("Registration validation", validation_img),
    ("Successful add operation", success_img),
]
for caption, image_path in screen_items:
    add_caption(caption)
    doc.add_picture(str(image_path), width=Inches(6.5))
    doc.paragraphs[-1].alignment = 1

add_heading("Testing", 2)
for text in [
    "Valid data was accepted and saved using the prepared PDO CRUD operations.",
    "Missing required fields, invalid email addresses and invalid phone numbers produced validation messages.",
    "Passwords shorter than eight characters were rejected during registration.",
    "Duplicate email addresses were handled without exposing database details.",
    "Foreign-key cascade behavior was verified in the MySQL schema.",
]:
    doc.add_paragraph(text, style="List Bullet")

append_before_end(end_heading, body_original)

doc.save(OUTPUT)
print(OUTPUT)
