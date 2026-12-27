<?php
require_once __DIR__ . "/../includes/lang.php";
require __DIR__ . "/../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "citizen") {
    header("Location: ../login.php");
    exit;
}

$col      = "name_" . $currentLang;
$services = $pdo->query("SELECT id, $col AS name FROM services ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$wilayas  = $pdo->query("SELECT id, $col AS name FROM municipalities ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

$jsText = [
    "months"      => t('months'),
    "days"        => $currentLang === "ar" ? t('days_full') : ["Dim", "Lun", "Mar", "Mer", "Jeu", "Ven", "Sam"],
    "daysFull"    => t('days_full'),
    "needWilaya"  => t('need_wilaya'),
    "needService" => t('need_service'),
    "pickDate"    => t('pick_date'),
    "noSlots"     => t('no_slots'),
    "full"        => t('slot_full'),
    "morning"     => t('morning'),
    "afternoon"   => t('afternoon'),
    "choice"      => t('your_choice'),
];

$activePage = 'book';
$pageTitle  = "SIGR-SB";
require __DIR__ . "/../includes/header.php";
?>

<main class="citizen-layout">

    <div class="citizen-main">
        <div class="citizen-content">

            <div class="page-title">
                <h2><i class="fa-solid fa-calendar-days"></i> <?php echo t('book_title'); ?></h2>
                <p><?php echo t('book_flow'); ?></p>
            </div>

            <div class="book-card">

                <div class="book-row">
                    <div class="field">
                        <label><span class="step-no">1</span><?php echo t('choose_wilaya'); ?></label>
                        <select id="municipality" class="book-select">
                            <option value="">—</option>
                            <?php foreach ($wilayas as $w): ?>
                                <option value="<?php echo $w['id']; ?>"><?php echo sprintf('%02d', $w['id']) . ' - ' . htmlspecialchars($w['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label><span class="step-no">2</span><?php echo t('choose_service'); ?></label>
                        <select id="service" class="book-select" disabled>
                            <option value="">—</option>
                            <?php foreach ($services as $s): ?>
                                <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="book-row">
                    <div class="field">
                        <label><span class="step-no">3</span><?php echo t('choose_date'); ?></label>
                        <div class="calendar locked" id="calBox">
                            <div class="cal-head">
                                <button type="button" id="prevMonth" class="cal-nav">&#8249;</button>
                                <strong id="monthLabel"></strong>
                                <button type="button" id="nextMonth" class="cal-nav">&#8250;</button>
                            </div>
                            <div class="cal-grid" id="calDays"></div>
                            <div class="cal-grid" id="calGrid"></div>
                        </div>
                    </div>

                    <div class="field">
                        <label><span class="step-no">4</span><?php echo t('choose_time'); ?></label>
                        <div id="slotsBox" class="slots-box"></div>
                        <p class="time-note"><i class="fa-solid fa-hourglass-half"></i> <?php echo t('slot_hint'); ?></p>
                        <p class="time-note"><i class="fa-solid fa-circle-info"></i> <?php echo t('time_note'); ?></p>
                    </div>
                </div>

                <div id="summary" class="book-summary" style="display:none;"></div>

                               <form method="post" action="confirm.php">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="municipality" id="f_municipality">
                    <input type="hidden" name="service" id="f_service">
                    <input type="hidden" name="date" id="f_date">
                    <input type="hidden" name="time" id="f_time">
                    <button type="submit" class="btn" id="confirmBtn" disabled>
                        <i class="fa-solid fa-calendar-check"></i> <?php echo t('confirm_booking'); ?>
                    </button>
                </form>

            </div>
        </div>
    </div>

    <?php require __DIR__ . "/../includes/citizen_nav.php"; ?>

</main>

<script>
const T = <?php echo json_encode($jsText, JSON_UNESCAPED_UNICODE); ?>;
const pad = n => String(n).padStart(2, "0");
const fmt = d => d.getFullYear() + "-" + pad(d.getMonth() + 1) + "-" + pad(d.getDate());

// 08:00 -> 08:10
const addMin = (t, m) => {
    const p = t.split(":").map(Number);
    const total = p[0] * 60 + p[1] + m;
    return pad(Math.floor(total / 60)) + ":" + pad(total % 60);
};
const range = t => t + " - " + addMin(t, 10);

const niceDate = iso => {
    const p = iso.split("-").map(Number);
    const d = new Date(p[0], p[1] - 1, p[2]);
    return T.daysFull[d.getDay()] + " " + d.getDate() + " " + T.months[d.getMonth()] + " " + d.getFullYear();
};

const today = new Date(); today.setHours(0, 0, 0, 0);
const minDate = new Date(today); minDate.setDate(minDate.getDate() + 1);
const maxDate = new Date(today); maxDate.setDate(maxDate.getDate() + 60);

let viewYear = minDate.getFullYear();
let viewMonth = minDate.getMonth();
let selDate = "", selTime = "";

const muniEl = document.getElementById("municipality");   // الولاية
const serviceEl = document.getElementById("service");     // الخدمة
const calBox = document.getElementById("calBox");
const slotsBox = document.getElementById("slotsBox");

document.getElementById("calDays").innerHTML =
    T.days.map(d => '<div class="cal-dayname">' + d + '</div>').join("");

function renderCalendar() {
    document.getElementById("monthLabel").textContent = T.months[viewMonth] + " " + viewYear;
    const grid = document.getElementById("calGrid");
    grid.innerHTML = "";

    const first = new Date(viewYear, viewMonth, 1);
    const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();

    for (let i = 0; i < first.getDay(); i++) {
        grid.appendChild(document.createElement("div"));
    }
    for (let day = 1; day <= daysInMonth; day++) {
        const d = new Date(viewYear, viewMonth, day);
        const btn = document.createElement("button");
        btn.type = "button";
        btn.textContent = day;
        btn.className = "cal-day";
        const weekend = d.getDay() === 5 || d.getDay() === 6;
        if (d < minDate || d > maxDate || weekend) {
            btn.disabled = true;
        } else {
            if (fmt(d) === selDate) btn.classList.add("selected");
            btn.onclick = () => { selDate = fmt(d); selTime = ""; renderCalendar(); loadSlots(); };
        }
        grid.appendChild(btn);
    }
}

document.getElementById("prevMonth").onclick = () => {
    viewMonth--; if (viewMonth < 0) { viewMonth = 11; viewYear--; } renderCalendar();
};
document.getElementById("nextMonth").onclick = () => {
    viewMonth++; if (viewMonth > 11) { viewMonth = 0; viewYear++; } renderCalendar();
};

function showHint(text) {
    slotsBox.innerHTML = '<p class="slots-hint">' + text + '</p>';
}

// الخدمة تُفتح بعد الولاية، والرزنامة بعد الاثنتين
function refreshLocks() {
    serviceEl.disabled = !muniEl.value;
    calBox.classList.toggle("locked", !(muniEl.value && serviceEl.value));
}

function loadSlots() {
    selTime = "";
    refreshLocks();
    updateSummary();
    if (!muniEl.value) { showHint(T.needWilaya); return; }
    if (!serviceEl.value) { showHint(T.needService); return; }
    if (!selDate) { showHint(T.pickDate); return; }

    fetch("slots.php?municipality=" + muniEl.value + "&service=" + serviceEl.value + "&date=" + selDate)
        .then(r => r.json())
        .then(data => {
            const slots = data.slots || [];
            if (!slots.length) { showHint(T.noSlots); return; }
            const build = (title, list) => {
                let h = '<h4>' + title + '</h4><div class="slots-grid">';
                list.forEach(s => {
                    h += s.left > 0
                        ? '<button type="button" class="slot" data-time="' + s.time + '">' + range(s.time) + '</button>'
                        : '<button type="button" class="slot" disabled title="' + T.full + '">' + range(s.time) + '</button>';
                });
                return h + '</div>';
            };
            slotsBox.innerHTML =
                build(T.morning, slots.filter(s => s.time < "13:00")) +
                build(T.afternoon, slots.filter(s => s.time >= "13:00"));

            slotsBox.querySelectorAll(".slot:not([disabled])").forEach(b => {
                b.onclick = () => {
                    slotsBox.querySelectorAll(".slot").forEach(x => x.classList.remove("selected"));
                    b.classList.add("selected");
                    selTime = b.dataset.time;
                    updateSummary();
                };
            });
        })
        .catch(() => { slotsBox.innerHTML = ""; });
}

function updateSummary() {
    const box = document.getElementById("summary");
    const btn = document.getElementById("confirmBtn");
    if (muniEl.value && serviceEl.value && selDate && selTime) {
        const wilayaName = muniEl.options[muniEl.selectedIndex].text.replace(/^\d+\s-\s/, "");
        box.textContent = T.choice + " " + wilayaName + " — " +
            serviceEl.options[serviceEl.selectedIndex].text + " — " + niceDate(selDate) + " — ";
        const span = document.createElement("span");
        span.className = "ltr";
        span.textContent = range(selTime);
        box.appendChild(span);
        box.style.display = "block";
        document.getElementById("f_municipality").value = muniEl.value;
        document.getElementById("f_service").value = serviceEl.value;
        document.getElementById("f_date").value = selDate;
        document.getElementById("f_time").value = selTime;
        btn.disabled = false;
    } else {
        box.style.display = "none";
        btn.disabled = true;
    }
}

muniEl.onchange = () => { if (!muniEl.value) serviceEl.value = ""; loadSlots(); };
serviceEl.onchange = loadSlots;
renderCalendar();
loadSlots();
</script>

<?php require __DIR__ . "/../includes/footer.php"; ?>