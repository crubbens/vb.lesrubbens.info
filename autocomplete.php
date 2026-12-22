<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Bonhomme Travels</title>
<link rel="stylesheet" href="css/fontawesome-free-7.3.1-web/css/all.min.css">
<link rel="stylesheet" href="styles.css?v=20261112h">

<style> /* modif couleur icones date & time picker */
    input[type="date"]::-webkit-calendar-picker-indicator, input[type="time"]::-webkit-calendar-picker-indicator{
        cursor:pointer;
        opacity:0.6;
        filter: brightness(0) saturate(100%) invert(91%) sepia(17%) saturate(474%) hue-rotate(343deg) brightness(100%) contrast(90%);
    }

    .autocomplete-container {
        position: relative;
        width: 300px;
    }

    #adresse {
        width: 100%;
        padding: 10px;
        font-size: 16px;
    }

    .suggestions {
        position: absolute;
        top: 40px;
        width: 100%;
        background: white;
        border: 1px solid #ccc;
        border-top: none;
        max-height: 200px;
        overflow-y: auto;
        z-index: 9999;
    }

    .suggestion-item {
        padding: 10px;
        cursor: pointer;
    }

    .suggestion-item:hover {
        background: #f0f0f0;
    }

</style>

</head>
<body>
<div class="container">
<div class="company-card">
    <div>
        <img src="images/Bonhomme Travels Ltd gold.png" alt="VB Luxury Transport Logo" width="45%;">
    </div>
    <div style="width:80%; margin:auto;">
        <h2>Distinction, Elegance & Discretion</h2>
        <p>Premium Chauffeur Service in London<br>
        Experience comfortable, stress‑free travel across London with our friendly, high‑end chauffeur service. Every journey is crafted to feel smooth, welcoming, and reliably luxurious.</p>
        <p><b>Always on time, always focused on your comfort.</b></p>
    </div>
</div>

<div class="booking-card" >
    <div class="card-glow"></div>
    <!-- Tabs -->
    <div class="tabs">
        <button type="button" class="tab active">
            <i class="fa-solid fa-suitcase"></i>
        </button>
        <button type="button" class="tab">
            <i class="fa-solid fa-plane"></i>
        </button>
    </div>
    <form>
        <!-- Nom / Email / Téléphone 
        <div class="form-row">
            <div class="field">
                <i class="fa-regular fa-user"></i>
                <input type="text" placeholder="Full Name">
            </div>
            <div class="field">
                <i class="fa-regular fa-at"></i>
                <input type="email" placeholder="Email Address">
            </div>
            <div class="field">
                <i class="fa-solid fa-phone"></i>
                <input type="tel" placeholder="Phone Number">
            </div>
        </div>
        <div class="separator"></div>-->
        <!-- Date / Heure -->
        <div class="form-row">
            <div class="field">
                <i class="fa-regular fa-calendar"></i>
                <input type="date">
            </div>
            <div class="field">
                <i class="fa-regular fa-clock"></i>
                <input type="time">
            </div>
        </div>
        <div class="separator"></div>
        <!-- Adresse Pickup -->
        <div class="field full-width">
            <i class="fa-solid fa-location-dot autocomplete-container"></i>
            <input type="text" id="adresse" placeholder="Pick-up Address" autocomplete="off">
            <div id="suggestions" class="suggestions"></div>
            <!-- Champs cachés envoyés au PHP -->
            <input type="hidden" id="adresse_complete" name="adresse_complete">
            <input type="hidden" id="lat" name="lat">
            <input type="hidden" id="lon" name="lon">
        </div>
        <!-- Destination -->
        <div class="field-group">
            <div class="field destination">
                <i class="fa-regular fa-flag"></i>
                <input type="text"
                       placeholder="Destination">
            </div>
            <div class="field trip-type">
                <select>
                    <option>Journey Type</option>
                    <option>One Way</option>
                    <option>Return</option>
                </select>
            </div>
        </div>
        <div class="separator"></div>
        <!-- Bagages / Animal -->
        <div class="form-row">
            <div class="field">
                <i class="fa-solid fa-suitcase"></i>
                <select>
                    <option>Luggage</option>
                    <option>0</option>
                    <option>1</option>
                    <option>2</option>
                    <option>3+</option>
                </select>
            </div>
            <div class="field">
                <i class="fa-solid fa-paw"></i>
                <select>
                    <option>Pet</option>
                    <option>None</option>
                    <option>Small</option>
                    <option>Medium</option>
                    <option>Large</option>
                </select>
            </div>
        </div>
        <div class="separator"></div>
        <!-- Note to driver -->
        <div class="form-row">
            <div class="field noteToDriver">
                <i class="fa-regular fa-note-sticky"></i>
                <textarea placeholder="Note to driver"></textarea>
            </div>
        </div>
        <button class="submit-btn">
            BOOK NOW
        </button>
    </form>
</div>
</div>

<script>
const input = document.getElementById("adresse");
const suggestionsBox = document.getElementById("suggestions");

// Détection code postal FR
function isFRPostcode(q) {
    return /^\d{5}$/.test(q);
}

input.addEventListener("input", async () => {
    const q = input.value.trim();
    if (q.length < 2) {
        suggestionsBox.innerHTML = "";
        return;
    }

    let results = [];

    // 🇫🇷 France — BAN
    if (isFRPostcode(q)) {
        const urlFR = `https://api-adresse.data.gouv.fr/search/?q=${encodeURIComponent(q)}&limit=8`;

        try {
            const resFR = await fetch(urlFR);
            const dataFR = await resFR.json();

            dataFR.features.forEach(f => {
                results.push({
                    label: f.properties.label,
                    lat: f.geometry.coordinates[1],
                    lon: f.geometry.coordinates[0]
                });
            });
        } catch (e) {
            console.error("Erreur BAN :", e);
        }
    }

// 🌍 Monde entier (UK inclus) — Nominatim
    const urlOSM = `https://nominatim.openstreetmap.org/search?format=json&addressdetails=1&limit=8&q=${encodeURIComponent(q)}`;

    try {
        const resOSM = await fetch(urlOSM);
        const dataOSM = await resOSM.json();

        dataOSM.forEach(item => {
            results.push({
                label: item.display_name,
                lat: item.lat,
                lon: item.lon
            });
        });
    } catch (e) {
        console.error("Erreur Nominatim :", e);
    }


    // Affichage des résultats
    suggestionsBox.innerHTML = "";

    results.forEach(r => {
        const item = document.createElement("div");
        item.className = "suggestion-item";
        item.textContent = r.label;

        item.addEventListener("click", () => {
            input.value = r.label;
            suggestionsBox.innerHTML = "";

            document.getElementById("adresse_complete").value = r.label;
            document.getElementById("lat").value = r.lat;
            document.getElementById("lon").value = r.lon;
        });

        suggestionsBox.appendChild(item);
    });
});
</script>

</body>
</html>