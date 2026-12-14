import React, { useState, useEffect, useCallback } from "react";
import buildingAtlas from "./assets/colony-buildings.webp";
import colonistAtlas from "./assets/colonist-portraits.webp";
import RulebookPage from "./Rulebook.jsx";
const API = "/api/v1";
const REFRESH_INTERVAL = 10000;
const PAGE_SIZE = 25;
const GRAM_RESOURCES = new Set(["vegetables", "grain", "artificial_meat", "medicinal_plants"]);
const MISSION_PRESETS = [
  { key: "easy", title: "Easy Start", description: "More production, no storms or meteorites, and no routine wear." },
  { key: "harsh", title: "Harsh Frontier", description: "Low production, severe wear, frequent storms, and meteorites." },
  { key: "standard", title: "Standard", description: "Current production and hazard rules." },
  { key: "storm", title: "Storm World", description: "Frequent long storms, stronger wind power, and regular meteorites." },
];
function missionSettingsForPreset(defaults, preset) {
  const settings = JSON.parse(JSON.stringify(defaults));
  if (preset === "easy") {
    for (const recipe of Object.values(settings.recipes)) {
      for (const [resource, amount] of Object.entries(recipe.outputs)) {
        recipe.outputs[resource] = Math.floor(amount * 1.5);
      }
    }
    settings.weather.storm_probability_percent = 0;
    settings.weather.meteorite_probability_percent = 0;
    settings.building_condition_loss_per_turn = 0;
  } else if (preset === "storm") {
    settings.weather.storm_probability_percent = 100;
    settings.weather.storm_period_hours = 48;
    settings.weather.storm_start_hour = 0;
    settings.weather.storm_duration_hours = 24;
    settings.weather.storm_wind_multiplier = 5;
    settings.weather.meteorite_probability_percent = 100;
    settings.weather.meteorite_period_hours = 96;
    settings.weather.first_meteorite_hour = 96;
    settings.building_condition_loss_per_turn = 2;
  } else if (preset === "harsh") {
    for (const recipe of Object.values(settings.recipes)) {
      for (const [resource, amount] of Object.entries(recipe.outputs)) {
        recipe.outputs[resource] = Math.floor(amount * 0.5);
      }
    }
    settings.weather.storm_probability_percent = 100;
    settings.weather.storm_period_hours = 72;
    settings.weather.storm_start_hour = 0;
    settings.weather.storm_duration_hours = 18;
    settings.weather.meteorite_probability_percent = 100;
    settings.weather.meteorite_period_hours = 72;
    settings.weather.first_meteorite_hour = 72;
    settings.building_condition_loss_per_turn = 8;
  }
  return settings;
}
const CSS = `
  * {
    box-sizing: border-box;
  }
  :root {
    color-scheme: dark;
    font-family: Inter, "Segoe UI", Arial, sans-serif;
    font-size: 18px;
    line-height: 1.5;
    background: #060a12;
    color: #dce7f3;
    font-synthesis: none;
    --background: #060a12;
    --panel: #0d1522;
    --border: #213247;
    --muted: #74899f;
    --cyan: #53d8f5;
    --green: #48d6a0;
    --yellow: #f5bf62;
    --red: #ff6b81;
  }
  body {
    margin: 0;
    min-width: 320px;
  }
  button, select, input {
    font: inherit;
  }
  button, select {
    cursor: pointer;
  }
  button:disabled {
    opacity: 0.4;
    cursor: not-allowed;
  }
  button:focus-visible,
  select:focus-visible {
    outline: 2px solid var(--cyan);
    outline-offset: 3px;
  }
  .space-app {
    min-height: 100vh;
    background:
      radial-gradient(
        ellipse at 85% 0%,
        rgba(22, 78, 120, 0.17),
        transparent 45%
      ),
      radial-gradient(
        ellipse at 0% 70%,
        rgba(35, 27, 90, 0.12),
        transparent 40%
      ),
      #060a12;
  }
  .topbar {
    position: sticky;
    top: 0;
    z-index: 20;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    padding: 18px 30px;
    background: rgba(6, 10, 18, 0.94);
    backdrop-filter: blur(16px);
    border-bottom: 1px solid var(--border);
  }
  .brand {
    display: flex;
    align-items: center;
    gap: 14px;
  }
  .brand-icon {
    width: 43px;
    height: 43px;
    display: grid;
    place-items: center;
    font-size: 31px;
    color: var(--cyan);
    border: 1px solid #31566b;
    background: #102331;
    border-radius: 10px;
    box-shadow: 0 0 25px #53d8f51a;
  }
  .brand-title {
    font-size: 20px;
    font-weight: 700;
    letter-spacing: 2px;
  }
  .brand-subtitle {
    margin-top: 5px;
    color: var(--muted);
    font-size: 15px;
    letter-spacing: 2px;
    text-transform: uppercase;
  }
  .connection {
    display: flex;
    align-items: center;
    gap: 9px;
    font-size: 16px;
    letter-spacing: 1px;
    color: var(--muted);
  }
  .connection-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--green);
    box-shadow: 0 0 12px var(--green);
  }
  .connection-dot.offline {
    background: var(--red);
    box-shadow: 0 0 12px var(--red);
  }
  .layout {
    display: grid;
    grid-template-columns: 235px minmax(0, 1fr);
    min-height: calc(100vh - 80px);
  }
  .sidebar {
    padding: 24px 16px;
    background: rgba(10, 16, 26, 0.8);
    border-right: 1px solid var(--border);
  }
  .sidebar-label {
    margin: 20px 12px 12px;
    font-size: 15px;
    color: var(--muted);
    letter-spacing: 2px;
    text-transform: uppercase;
  }
  .nav-button {
    display: flex;
    align-items: center;
    gap: 12px;
    width: 100%;
    padding: 13px 14px;
    margin: 5px 0;
    background: transparent;
    color: #91a4b9;
    border: 1px solid transparent;
    border-radius: 7px;
    text-align: left;
    font-size: 18px;
    transition: 0.15s;
  }
  .nav-button:hover {
    background: #142131;
    color: white;
  }
  .nav-button.active {
    color: var(--cyan);
    background: #102533;
    border-color: #23495d;
  }
  .nav-icon {
    width: 20px;
    text-align: center;
    font-size: 20px;
  }
  .sidebar-footer {
    margin-top: 35px;
    padding: 16px 12px;
    border-top: 1px solid var(--border);
    color: var(--muted);
    font-size: 16px;
    line-height: 1.9;
  }
  .wiki-section {
    max-width: 1500px;
  }
  .wiki-intro {
    margin: 8px 0 0;
    color: var(--muted);
  }
  .wiki-layout {
    display: grid;
    grid-template-columns: minmax(210px, 270px) minmax(0, 1fr);
    gap: 20px;
    align-items: start;
  }
  .wiki-toc {
    position: sticky;
    top: 105px;
    max-height: calc(100vh - 125px);
    overflow-y: auto;
  }
  .wiki-toc h2 {
    margin: 0 0 12px;
    font-size: 20px;
  }
  .wiki-toc nav {
    display: grid;
    gap: 5px;
  }
  .wiki-toc-link {
    color: #a8bbcf;
    text-decoration: none;
    font-size: 15px;
    line-height: 1.4;
  }
  .wiki-toc-link:hover,
  .wiki-article a {
    color: var(--cyan);
  }
  .wiki-toc-link.level-3 {
    padding-left: 14px;
    color: var(--muted);
  }
  .wiki-article {
    min-width: 0;
    padding: 30px;
    overflow-wrap: anywhere;
  }
  .wiki-article h1,
  .wiki-article h2,
  .wiki-article h3 {
    scroll-margin-top: 105px;
    line-height: 1.25;
  }
  .wiki-article h1 {
    margin-top: 0;
    color: var(--cyan);
  }
  .wiki-article h2 {
    margin-top: 38px;
    padding-bottom: 9px;
    border-bottom: 1px solid var(--border);
  }
  .wiki-article h3 {
    margin-top: 28px;
    color: #c9d8e8;
  }
  .wiki-article p,
  .wiki-article li {
    color: #bdcada;
  }
  .wiki-article li + li {
    margin-top: 5px;
  }
  .wiki-article code,
  .wiki-code {
    padding: 2px 5px;
    color: #a6e6f4;
    background: #101e2c;
    border-radius: 4px;
  }
  .wiki-code {
    display: block;
    padding: 16px;
    overflow-x: auto;
  }
  .wiki-table-wrap {
    margin: 18px 0 24px;
    overflow-x: auto;
  }
  .wiki-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 520px;
  }
  .wiki-table th,
  .wiki-table td {
    padding: 11px 13px;
    border: 1px solid var(--border);
    text-align: left;
    vertical-align: top;
  }
  .wiki-table th {
    color: #dce7f3;
    background: #142131;
  }
  .wiki-table td {
    color: #bdcada;
  }
  .wiki-article hr {
    border: 0;
    border-top: 1px solid var(--border);
    margin: 28px 0;
  }
  .main {
    min-width: 0;
    padding: 28px;
  }
  .toolbar {
    display: flex;
    align-items: end;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 24px;
  }
  .field {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }
  .field label {
    color: var(--muted);
    font-size: 15px;
    letter-spacing: 1.5px;
    text-transform: uppercase;
  }
  .field.invalid input[type="number"] {
    border-color: #df657b;
    box-shadow: 0 0 0 2px #df657b33;
  }
  .storm-timing-note {
    margin: 0 0 12px;
    color: var(--muted);
    line-height: 1.5;
  }
  .storm-timing-warning {
    margin: 0 0 12px;
    padding: 10px 12px;
    border: 1px solid #a45565;
    border-radius: 6px;
    background: #291720;
    color: #ffb4c0;
  }
  select, .button {
    min-height: 39px;
    padding: 10px 14px;
    background: #101b29;
    border: 1px solid #2a4056;
    color: #dce7f3;
    border-radius: 6px;
    font-size: 17px;
  }
  input[type="password"] {
    min-height: 42px;
    padding: 10px 14px;
    background: #0a121c;
    border: 1px solid #2a4056;
    color: #dce7f3;
    border-radius: 6px;
  }
  input[type="number"] {
    width: 100%;
    min-height: 38px;
    padding: 7px 10px;
    background: #0a121c;
    border: 1px solid #2a4056;
    color: #dce7f3;
    border-radius: 6px;
    font-size: 16px;
  }
  .mission-settings {
    display: grid;
    gap: 16px;
  }
  .operator-warning {
    padding: 16px 18px;
    border: 1px solid #b27b36;
    border-left: 5px solid var(--yellow);
    border-radius: 8px;
    background: #241d13;
    color: #f4e5c8;
  }
  .operator-warning strong {
    display: block;
    margin-bottom: 6px;
  }
  .operator-warning ul {
    margin: 8px 0;
    padding-left: 24px;
  }
  .mission-confirm-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 20px;
  }
  .settings-group {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 12px;
  }
  .preset-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 10px;
    margin-top: 12px;
  }
  .preset-option {
    min-height: 102px;
    padding: 12px;
    text-align: left;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: #0c1622;
    color: #dce7f3;
  }
  .preset-option[aria-pressed="true"] {
    border-color: var(--cyan);
    background: #102331;
  }
  .preset-option strong,
  .preset-option span {
    display: block;
  }
  .preset-option span {
    margin-top: 5px;
    color: var(--muted);
    font-size: 14px;
  }
  .settings-card {
    padding: 14px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: #0c1622;
  }
  .settings-card h3 {
    margin: 0 0 12px;
    font-size: 17px;
  }
  .settings-card details {
    margin-top: 10px;
    border-top: 1px solid var(--border);
    padding-top: 10px;
  }
  .settings-card summary {
    cursor: pointer;
    font-weight: 700;
  }
  .settings-fields {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(145px, 1fr));
    gap: 10px;
    margin-top: 12px;
  }
  .settings-fields .field label {
    font-size: 12px;
    letter-spacing: .5px;
  }
  select {
    min-width: 180px;
  }
  .button:hover:not(:disabled) {
    border-color: var(--cyan);
    color: var(--cyan);
  }
  .button.primary {
    background: #123443;
    color: var(--cyan);
    border-color: #2b6174;
  }
  .button.danger {
    color: #ff9aa8;
    border-color: #8d4050;
    background: #291720;
  }
  .button.small {
    min-height: 28px;
    padding: 5px 9px;
    font-size: 15px;
  }
  .toolbar-spacer {
    flex: 1;
  }
  .checkbox {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 17px;
    color: var(--muted);
    min-height: 39px;
  }
  input[type="checkbox"] {
    accent-color: var(--cyan);
  }
  .hero {
    position: relative;
    overflow: hidden;
    min-height: 185px;
    padding: 30px;
    margin-bottom: 24px;
    border: 1px solid #29445b;
    border-radius: 12px;
    background:
      linear-gradient(
        90deg,
        #0e1c2c 0%,
        #101d30 55%,
        #101f36 100%
      );
  }
  .terminal-banner {
    padding: 22px 26px;
    margin-bottom: 24px;
    border: 2px solid var(--green);
    border-radius: 10px;
    background: linear-gradient(110deg, #123028, #0d1d22);
  }
  .terminal-banner.defeat {
    border-color: var(--red);
    background: linear-gradient(110deg, #321d2a, #1b1721);
  }
  .terminal-banner h2 {
    margin: 0;
    color: var(--green);
    font-size: 25px;
  }
  .terminal-banner.defeat h2 {
    color: var(--red);
  }
  .terminal-banner p {
    margin: 8px 0 0;
    font-size: 18px;
  }
  .defeat-report {
    margin-top: 20px;
    padding: 20px;
    border: 1px solid rgba(255, 103, 126, 0.42);
    border-radius: 9px;
    background: rgba(8, 14, 24, 0.48);
  }
  .defeat-report h3,
  .defeat-report h4 {
    margin: 0 0 12px;
  }
  .defeat-report h3 {
    color: #ff9aab;
    font-size: 20px;
    letter-spacing: 1px;
    text-transform: uppercase;
  }
  .defeat-report h4 {
    margin-top: 22px;
    color: #e4edf7;
    font-size: 17px;
  }
  .defeat-report p {
    margin: 8px 0;
  }
  .defeat-report-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    gap: 10px;
    margin-top: 16px;
  }
  .defeat-report-stat {
    padding: 12px;
    border: 1px solid var(--border);
    border-radius: 7px;
    background: rgba(16, 29, 45, 0.78);
  }
  .defeat-report-stat span {
    display: block;
    color: var(--muted);
    font-size: 13px;
    letter-spacing: 1px;
    text-transform: uppercase;
  }
  .defeat-report-stat strong {
    display: block;
    margin-top: 5px;
    font-size: 18px;
  }
  .defeat-timeline {
    display: grid;
    gap: 9px;
    margin: 0;
    padding-left: 24px;
  }
  .defeat-timeline li {
    padding-left: 4px;
    color: #dce6f1;
  }
  .defeat-timeline strong {
    color: #fff;
  }
  .defeat-evidence-note {
    margin-top: 16px !important;
    color: var(--muted);
    font-size: 14px !important;
  }
  .defeat-cause-list {
    display: grid;
    gap: 8px;
    margin: 0;
    padding: 0;
    list-style: none;
  }
  .defeat-cause-list li {
    padding: 11px 12px;
    border-left: 3px solid var(--red);
    background: rgba(255, 103, 126, 0.07);
  }
  .hero-content {
    position: relative;
    z-index: 2;
  }
  .eyebrow {
    color: var(--cyan);
    font-size: 15px;
    letter-spacing: 3px;
    text-transform: uppercase;
  }
  .hero h1 {
    margin: 15px 0 8px;
    font-size: clamp(32px, 4vw, 44px);
    font-weight: 600;
    letter-spacing: 1px;
  }
  .hero-description {
    color: #8fa6bd;
    font-size: 18px;
    line-height: 1.6;
  }
  .hero-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    margin-top: 23px;
    color: #8fa6bd;
    font-size: 16px;
    letter-spacing: 1px;
  }
  .hero-meta strong {
    color: #e0f4ff;
    margin-left: 6px;
  }
  .planet {
    position: absolute;
    right: 30px;
    top: 50%;
    transform: translateY(-50%);
    width: 250px;
    height: 250px;
    border-radius: 50%;
    opacity: 0.6;
    background:
      repeating-linear-gradient(
        -18deg,
        transparent 0px,
        transparent 18px,
        #7ab6ce12 20px,
        transparent 27px
      ),
      radial-gradient(
        circle at 30% 30%,
        #6aabc6,
        #24425f 35%,
        #14243e 60%,
        #080e19 80%
      );
    box-shadow:
      0 0 70px #4587b322,
      inset -30px -15px 60px #050a14;
  }
  .planet::after {
    content: "";
    position: absolute;
    width: 360px;
    height: 65px;
    left: -55px;
    top: 95px;
    border: 1px solid #8ad8ee44;
    border-radius: 50%;
    transform: rotate(-22deg);
  }
  .metrics {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 26px;
  }
  .metric {
    padding: 20px;
    border: 1px solid var(--border);
    background: var(--panel);
    border-radius: 9px;
    min-width: 0;
  }
  .metric-label {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    color: var(--muted);
    font-size: 15px;
    letter-spacing: 1.4px;
    text-transform: uppercase;
  }
  .metric-icon {
    color: var(--cyan);
    font-size: 22px;
  }
  .metric-value {
    margin: 16px 0 8px;
    font-size: 34px;
    font-weight: 600;
    color: #edf7ff;
    font-variant-numeric: tabular-nums;
  }
  .metric-description {
    color: var(--muted);
    font-size: 16px;
  }
  .section {
    margin-bottom: 28px;
  }
  .section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 15px;
  }
  .section-title {
    margin: 0;
    font-size: 19px;
    font-weight: 600;
    letter-spacing: 0.5px;
  }
  .section-count {
    color: var(--muted);
    font-size: 16px;
    letter-spacing: 1px;
  }
  .panel {
    background: var(--panel);
    border: 1px solid var(--border);
    border-radius: 9px;
    overflow: hidden;
  }
  .resource-grid {
    display: grid;
    grid-template-columns: repeat(
      auto-fit,
      minmax(220px, 1fr)
    );
    gap: 13px;
  }
  .resource-card {
    min-width: 0;
    padding: 18px;
    background: var(--panel);
    border: 1px solid var(--border);
    border-radius: 9px;
  }
  .resource-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 18px;
  }
  .resource-icon {
    display: grid;
    place-items: center;
    width: 39px;
    height: 39px;
    border-radius: 8px;
    background: #152a39;
    border: 1px solid #28465b;
    color: var(--cyan);
    font-size: 25px;
    flex-shrink: 0;
  }
  .resource-name {
    font-size: 18px;
    font-weight: 600;
    text-transform: capitalize;
  }
  .resource-subtitle {
    margin-top: 5px;
    font-size: 15px;
    color: var(--muted);
  }
  .resource-amount {
    font-size: 29px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
  }
  .resource-capacity {
    font-size: 17px;
    font-weight: normal;
    color: var(--muted);
  }
  .progress-track {
    width: 100%;
    height: 5px;
    background: #202e3d;
    border-radius: 4px;
    overflow: hidden;
    margin: 12px 0;
  }
  .progress-fill {
    height: 100%;
    border-radius: 4px;
    transition: width 0.4s ease;
  }
  .progress-label {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    color: var(--muted);
    font-size: 16px;
  }
  .resource-flows {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    padding-top: 14px;
    margin-top: 14px;
    border-top: 1px solid var(--border);
    font-size: 16px;
  }
  .positive {
    color: var(--green);
  }
  .negative {
    color: var(--red);
  }
  .warning {
    color: var(--yellow);
  }
  .muted {
    color: var(--muted);
  }
  .cyan {
    color: var(--cyan);
  }
  .table-wrap {
    overflow-x: auto;
  }
  table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    white-space: nowrap;
    font-size: 17px;
  }
  th {
    padding: 14px 16px;
    background: #111e2d;
    color: var(--muted);
    font-size: 15px;
    font-weight: 500;
    letter-spacing: 1px;
    text-transform: uppercase;
    border-bottom: 1px solid var(--border);
  }
  td {
    padding: 15px 16px;
    border-bottom: 1px solid #1b2a3a;
  }
  tr:last-child td {
    border-bottom: none;
  }
  tbody tr:hover {
    background: #12202d;
  }
  .person {
    display: flex;
    align-items: center;
    gap: 11px;
  }
  .avatar {
    width: 56px;
    height: 56px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    background-color: #193343;
    background-image: url("${colonistAtlas}");
    background-size: 400% 400%;
    background-repeat: no-repeat;
    border: 1px solid #2c4e61;
    flex: 0 0 56px;
    box-shadow: 0 0 14px #53d8f522;
  }
  .person-name {
    font-weight: 600;
  }
  .person-key {
    margin-top: 4px;
    font-size: 15px;
    color: var(--muted);
  }
  .badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 9px;
    border: 1px solid #314356;
    border-radius: 4px;
    background: #172330;
    color: #9bb1c7;
    font-size: 15px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }
  .badge.green {
    color: var(--green);
    background: #123028;
    border-color: #235143;
  }
  .badge.red {
    color: var(--red);
    background: #321d2a;
    border-color: #5d2c40;
  }
  .badge.yellow {
    color: var(--yellow);
    background: #30291b;
    border-color: #57472b;
  }
  .mini-progress {
    min-width: 95px;
    max-width: 140px;
  }
  .mini-progress .progress-track {
    height: 4px;
    margin: 6px 0 0;
  }
  .building-grid {
    display: grid;
    grid-template-columns: repeat(
      auto-fit,
      minmax(260px, 1fr)
    );
    gap: 14px;
  }
  .building-card {
    padding: 19px;
    background: var(--panel);
    border: 1px solid var(--border);
    border-radius: 9px;
    min-width: 0;
  }
  .building-header {
    display: flex;
    justify-content: space-between;
    align-items: start;
    gap: 10px;
    margin-bottom: 18px;
  }
  .building-art {
    width: 104px;
    height: 104px;
    flex: 0 0 104px;
    border: 1px solid #294052;
    border-radius: 8px;
    background-color: #101a24;
    background-image: url("${buildingAtlas}");
    background-size: 400% 400%;
    background-repeat: no-repeat;
    box-shadow: inset 0 0 20px #07101988;
  }
  .building-name {
    margin: 0 0 6px;
    font-size: 18px;
    font-weight: 600;
    overflow-wrap: anywhere;
  }
  .building-type {
    font-size: 16px;
    color: var(--muted);
  }
  .building-stats {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin: 18px 0;
  }
  .building-stat {
    background: #101d2a;
    padding: 11px;
    border: 1px solid #1e3042;
    border-radius: 5px;
  }
  .building-stat-label {
    font-size: 15px;
    letter-spacing: 1px;
    color: var(--muted);
    text-transform: uppercase;
  }
  .building-stat-value {
    margin-top: 7px;
    font-size: 20px;
  }
  .event {
    display: flex;
    align-items: start;
    gap: 15px;
    padding: 17px 20px;
    border-bottom: 1px solid var(--border);
  }
  .event:last-child {
    border-bottom: none;
  }
  .event-marker {
    width: 9px;
    height: 9px;
    margin-top: 5px;
    border-radius: 50%;
    background: var(--cyan);
    box-shadow: 0 0 10px #53d8f544;
    flex-shrink: 0;
  }
  .event-marker.danger {
    background: var(--red);
  }
  .event-marker.warn {
    background: var(--yellow);
  }
  .event-content {
    flex: 1;
    min-width: 0;
  }
  .event-title {
    font-size: 18px;
    font-weight: 600;
    overflow-wrap: anywhere;
  }
  .event-section-title {
    padding: 17px 20px 10px;
    color: var(--cyan);
    font-size: 16px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
  }
  .tick-flow {
    padding: 17px 20px;
    border-bottom: 1px solid var(--border);
  }
  .tick-flow:last-child {
    border-bottom: none;
  }
  .tick-flow-heading {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
    font-size: 18px;
    font-weight: 600;
  }
  .tick-flow-list {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 10px 18px;
    margin-top: 14px;
  }
  .tick-flow-item {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 6px 14px;
    color: var(--muted);
    font-size: 16px;
  }
  .event-message {
    margin-top: 7px;
    color: #8fa5bb;
    font-size: 17px;
    line-height: 1.6;
    overflow-wrap: anywhere;
  }
  .event-meta {
    margin-top: 8px;
    color: var(--muted);
    font-size: 15px;
  }
  .pagination {
    display: flex;
    justify-content: center;
    padding: 17px;
  }
  .empty {
    padding: 35px;
    text-align: center;
    color: var(--muted);
    font-size: 18px;
  }
  .error {
    padding: 15px 18px;
    margin-bottom: 20px;
    color: #ff9baa;
    background: #281622;
    border: 1px solid #643044;
    border-radius: 7px;
    font-size: 17px;
    line-height: 1.7;
  }
  .loading {
    padding: 35px;
    text-align: center;
    color: var(--cyan);
    font-size: 18px;
    letter-spacing: 2px;
  }
  .raw-json {
    margin: 0;
    padding: 20px;
    overflow: auto;
    max-height: 650px;
    color: #91d7e5;
    background: #080f19;
    font-family: monospace;
    font-size: 17px;
    line-height: 1.7;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
  }
  .modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 100;
    background: #03070cdd;
    backdrop-filter: blur(7px);
    display: grid;
    place-items: center;
    padding: 20px;
  }
  .modal {
    width: min(720px, 100%);
    max-height: 85vh;
    overflow: auto;
    background: #101a28;
    border: 1px solid #36536a;
    border-radius: 12px;
    box-shadow: 0 20px 100px #0009;
  }
  .modal-header {
    position: sticky;
    top: 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    padding: 20px;
    background: #101a28;
    border-bottom: 1px solid var(--border);
  }
  .modal-header h2 {
    margin: 0;
    font-size: 20px;
  }
  .modal-body {
    padding: 20px;
  }
  .detail-row {
    display: grid;
    grid-template-columns: minmax(100px, 160px) 1fr;
    gap: 15px;
    padding: 12px 0;
    border-bottom: 1px solid var(--border);
    font-size: 17px;
    line-height: 1.6;
  }
  .detail-label {
    color: var(--muted);
    text-transform: capitalize;
  }
  .detail-value {
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    min-width: 0;
  }
  .footer {
    padding: 20px 0 0;
    border-top: 1px solid var(--border);
    color: var(--muted);
    font-size: 15px;
    letter-spacing: 1px;
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
  }
  @media (max-width: 1100px) {
    .metrics {
      grid-template-columns: repeat(2, 1fr);
    }
    .layout {
      grid-template-columns: 190px minmax(0, 1fr);
    }
    .main {
      padding: 20px;
    }
  }
  @media (max-width: 760px) {
    .layout {
      display: block;
    }
    .sidebar {
      display: flex;
      overflow-x: auto;
      gap: 6px;
      padding: 10px;
      border-right: none;
      border-bottom: 1px solid var(--border);
    }
    .sidebar-label,
    .sidebar-footer {
      display: none;
    }
    .nav-button {
      width: auto;
      flex-shrink: 0;
      white-space: nowrap;
    }
    .wiki-layout {
      grid-template-columns: minmax(0, 1fr);
    }
    .wiki-toc {
      position: static;
      max-height: 300px;
    }
    .wiki-article {
      padding: 20px;
    }
    .topbar {
      padding: 14px;
    }
    .brand-title {
      font-size: 17px;
    }
    .brand-subtitle {
      font-size: 14px;
    }
    .main {
      padding: 14px;
    }
    .hero {
      padding: 22px;
    }
    .planet {
      right: -100px;
      opacity: 0.25;
    }
    .metric {
      padding: 14px;
    }
    .metric-value {
      font-size: 28px;
    }
    .field {
      flex: 1;
    }
    select {
      min-width: 120px;
      width: 100%;
    }
    .connection {
      font-size: 15px;
    }
    .toolbar-spacer {
      display: none;
    }
  }
`;
const NAVIGATION = [
  { id: "overview", icon: "◈", label: "Overview" },
  { id: "wiki", icon: "▤", label: "Rules Wiki" },
  { id: "resources", icon: "⬡", label: "Resources" },
  { id: "colonists", icon: "♙", label: "Colonists" },
  { id: "buildings", icon: "▥", label: "Infrastructure" },
  { id: "events", icon: "≋", label: "Simulation Events" },
  { id: "agent-actions", icon: "⌁", label: "Agent Actions" },
  { id: "snapshots", icon: "◷", label: "Snapshots" },
  { id: "telemetry", icon: "⌘", label: "Raw Telemetry" },
];
const RESOURCE_ICONS = {
  food: "✿",
  water: "◉",
  oxygen: "◎",
  power: "ϟ",
  energy: "ϟ",
  electricity: "ϟ",
  metals: "⬢",
  metal: "⬢",
  medicine: "✚",
  medical_supplies: "✚",
  bioplastics: "⬡",
  ore: "◆",
  spare_parts: "⚙",
  fuel: "♨",
};
const BUILDING_SPRITES = {
  airlock: 0,
  connection: 1,
  oxygen_generator: 2,
  canteen: 3,
  bio_dome: 4,
  greenhouse: 4,
  dorm: 5,
  dormitory: 5,
  cabin: 6,
  sick_bay: 7,
  storage: 8,
  processing_plant: 9,
  mining_facility: 9,
  mine: 9,
  factory: 10,
  maintenance_workshop: 10,
  lab: 11,
  control_center: 12,
  bar: 14,
  multi_dome: 14,
  recreation_dome: 14,
  solar_array: 15,
  solar_panel: 15,
  wind_turbine: 15,
  power_collector: 15,
  battery_storage: 15,
  water_extractor: 2,
  water_tank: 8,
  landing_pad: 15,
  starport: 15,
  radio_antenna: 12,
  telescope: 12,
  anti_meteor_laser: 15,
  lightning_rod: 15,
};
function spritePosition(index) {
  const column = index % 4;
  const row = Math.floor(index / 4);

  return {
    backgroundPosition: `${column * 100 / 3}% ${row * 100 / 3}%`,
  };
}
function humanize(value) {
  return String(value ?? "Unknown")
    .replace(/[_-]/g, " ")
    .replace(/\b\w/g, (letter) => letter.toUpperCase());
}
function formatNumber(value) {
  if (value === null || value === undefined) {
    return "—";
  }
  if (
    typeof value === "number" &&
    Number.isFinite(value)
  ) {
    return new Intl.NumberFormat("en-US", {
      maximumFractionDigits: 2,
    }).format(value);
  }
  return String(value);
}
function displayValue(value) {
  if (value === null || value === undefined) {
    return "—";
  }
  if (typeof value === "boolean") {
    return value ? "Yes" : "No";
  }
  if (typeof value === "object") {
    return JSON.stringify(value, null, 2);
  }
  return formatNumber(value);
}
function numeric(value) {
  if (
    value === null ||
    value === undefined ||
    value === "" ||
    typeof value === "boolean"
  ) {
    return null;
  }
  const number = Number(value);
  return Number.isFinite(number) ? number : null;
}
function normalizeCollection(value) {
  if (Array.isArray(value)) {
    return value.map((item, index) => {
      if (item && typeof item === "object") {
        return item;
      }
      return {
        key: String(item ?? index),
        value: item,
      };
    });
  }
  if (value && typeof value === "object") {
    return Object.entries(value).map(([key, item]) => {
      if (
        item &&
        typeof item === "object" &&
        !Array.isArray(item)
      ) {
        return {
          key,
          ...item,
        };
      }
      return {
        key,
        value: item,
      };
    });
  }
  return [];
}
function extractList(response, key) {
  if (Array.isArray(response)) {
    return normalizeCollection(response);
  }
  return normalizeCollection(
    response?.[key] ??
    response?.items ??
    response?.results ??
    response?.data?.[key] ??
    response?.data?.items ??
    response?.data
  );
}
function getKey(item) {
  return (
    item?.key ??
    item?.world_key ??
    item?.colony_key ??
    item?.id
  );
}
function getPage(response) {
  return (
    response?.page ??
    response?.data?.page ??
    {
      has_more: false,
      next_cursor: null,
    }
  );
}
function getTone(value) {
  if (value === null || value === undefined) {
    return "#74899f";
  }
  if (value <= 25) {
    return "#ff6b81";
  }
  if (value <= 50) {
    return "#f5bf62";
  }
  return "#48d6a0";
}
function errorMessage(error) {
  return error?.message ?? "Unexpected error";
}
async function apiGet(path, params = {}, signal) {
  const query = new URLSearchParams();
  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined && value !== null) {
      query.set(key, String(value));
    }
  });
  const url =
    `${API}${path}` +
    (query.size ? `?${query.toString()}` : "");
  const response = await fetch(url, {
    method: "GET",
    headers: {
      Accept: "application/json",
    },
    cache: "no-store",
    signal,
  });
  const text = await response.text();
  let data;
  try {
    data = text ? JSON.parse(text) : null;
  } catch {
    throw new Error(
      `Invalid JSON response (HTTP ${response.status})`
    );
  }
  if (!response.ok) {
    throw new Error(
      data?.error?.message ??
      `HTTP ${response.status}`
    );
  }
  return data;
}
async function fetchAll(path, collection, signal) {
  const items = [];
  const seenCursors = new Set();
  let cursor = null;
  while (true) {
    const response = await apiGet(
      path,
      {
        limit: 100,
        after: cursor,
      },
      signal
    );
    items.push(...extractList(response, collection));
    const page = getPage(response);
    if (
      !page.has_more ||
      page.next_cursor === null ||
      page.next_cursor === undefined
    ) {
      break;
    }
    const next = String(page.next_cursor);
    if (seenCursors.has(next)) {
      throw new Error("API returned a repeated cursor.");
    }
    seenCursors.add(next);
    cursor = next;
  }
  return items;
}
async function fetchAllBefore(path, collection, cursorName, signal) {
  const items = [];
  const seenCursors = new Set();
  let cursor = null;
  let page;
  do {
    const query = { limit: 100 };
    if (cursor !== null) query[cursorName] = cursor;
    const response = await apiGet(path, query, signal);
    items.push(...extractList(response, collection));
    page = getPage(response);
    if (!page.has_more || page.next_cursor == null) break;
    const next = String(page.next_cursor);
    if (seenCursors.has(next)) throw new Error("API returned a repeated history cursor.");
    seenCursors.add(next);
    cursor = next;
  } while (true);
  return items;
}
function ProgressBar({ value, color }) {
  const percentage = numeric(value);
  const width =
    percentage === null
      ? 0
      : Math.max(0, Math.min(100, percentage));
  return (
    <div
      className="progress-track"
      role="progressbar"
      aria-valuemin={0}
      aria-valuemax={100}
      aria-valuenow={
        percentage === null ? undefined : width
      }
    >
      <div
        className="progress-fill"
        style={{
          width: `${width}%`,
          background: color ?? getTone(percentage),
        }}
      />
    </div>
  );
}
function MiniProgress({ value }) {
  const number = numeric(value);
  if (number === null) {
    return <span>{displayValue(value)}</span>;
  }
  return (
    <div className="mini-progress">
      <span style={{ color: getTone(number) }}>
        {formatNumber(number)}%
      </span>
      <ProgressBar value={number} />
    </div>
  );
}
function Badge({ children, tone = "" }) {
  return (
    <span className={`badge ${tone}`}>
      {children}
    </span>
  );
}
function Metric({
  label,
  value,
  icon,
  description,
  color,
}) {
  return (
    <div className="metric">
      <div className="metric-label">
        {label}
        <span className="metric-icon">
          {icon}
        </span>
      </div>
      <div
        className="metric-value"
        style={color ? { color } : undefined}
      >
        {value}
      </div>
      <div className="metric-description">
        {description}
      </div>
    </div>
  );
}
function Section({
  title,
  count,
  children,
  action,
}) {
  return (
    <section className="section">
      <div className="section-heading">
        <h2 className="section-title">
          {title}
        </h2>
        <div className="section-count">
          {count !== undefined && (
            <span>{count} RECORDS </span>
          )}
          {action}
        </div>
      </div>
      {children}
    </section>
  );
}
function Empty({ children }) {
  return (
    <div className="empty">
      {children ?? "No records available."}
    </div>
  );
}
function ResourceCard({ resource, onDetails }) {
  const key =
    resource.key ??
    resource.type ??
    resource.name ??
    "resource";
  const quantity = numeric(
    resource.quantity ??
    resource.amount ??
    resource.value
  );
  const capacity = numeric(
    resource.capacity ??
    resource.max_capacity
  );
  const flows =
    resource.flows ??
    resource.last_turn ??
    resource.latest_flows ??
    {};
  const produced = numeric(
    resource.produced ??
    resource.production ??
    resource.last_produced ??
    resource.production_per_tick ??
    flows.produced ??
    flows.production
  );
  const consumed = numeric(
    resource.consumed ??
    resource.consumption ??
    resource.last_consumed ??
    resource.consumption_per_tick ??
    flows.consumed ??
    flows.consumption
  );
  const net = numeric(
    resource.net ??
    resource.delta ??
    flows.net ??
    flows.delta
  ) ?? (
    produced !== null && consumed !== null
      ? produced - consumed
      : null
  );
  const percentage =
    capacity !== null &&
    capacity > 0 &&
    quantity !== null
      ? (quantity / capacity) * 100
      : null;
  return (
    <article className="resource-card">
      <div className="resource-header">
        <div className="resource-icon">
          {RESOURCE_ICONS[key] ?? "⬡"}
        </div>
        <div style={{ flex: 1, minWidth: 0 }}>
          <div className="resource-name">
            {humanize(resource.name ?? key)}
          </div>
          <div className="resource-subtitle">
            {resource.unit ?? "Resource storage"}
          </div>
        </div>
        <button
          className="button small"
          onClick={() => onDetails(resource)}
        >
          ↗
        </button>
      </div>
      <div className="resource-amount">
        {formatNumber(quantity)}
        <span className="resource-capacity">
          {" / "}
          {formatNumber(capacity)}
          {resource.unit ? ` ${resource.unit}` : ""}
        </span>
      </div>
      <ProgressBar value={percentage} />
      <div className="progress-label">
        <span>Storage utilization</span>
        <span>
          {percentage === null
            ? "—"
            : `${percentage.toFixed(1)}%`}
        </span>
      </div>
      <div className="resource-flows">
        <span className="positive">
          IN {produced === null
            ? "—"
            : `+${formatNumber(produced)}`}
        </span>
        <span className="negative">
          OUT {consumed === null
            ? "—"
            : `-${formatNumber(Math.abs(consumed))}`}
        </span>
        <span
          className={
            net === null
              ? "muted"
              : net >= 0
                ? "positive"
                : "negative"
          }
        >
          NET {net === null
            ? "—"
            : `${net > 0 ? "+" : ""}${formatNumber(net)}`}
        </span>
      </div>
    </article>
  );
}
function ResourceTrend({ resources = [], snapshots = [] }) {
  const [selectedKey, setSelectedKey] = useState("food");
  const selectedResource = resources.find(
    (resource) => String(resource.key) === selectedKey
  ) ?? resources[0];
  const resourceKey = selectedResource?.key;
  const points = snapshots
    .map((snapshot) => ({
      tick: numeric(snapshot.tick),
      quantity: numeric(snapshot.resources?.[resourceKey]?.quantity),
    }))
    .filter((point) => point.tick !== null && point.quantity !== null)
    .sort((left, right) => left.tick - right.tick);

  if (points.length === 0 || selectedResource === undefined) {
    return <Empty>Resource history will appear after the first completed turn.</Empty>;
  }

  const chart = { left: 76, right: 860, top: 28, bottom: 218 };
  const maximum = Math.max(1, ...points.map((point) => point.quantity));
  const coordinates = points.map((point, index) => ({
    ...point,
    x: points.length === 1
      ? (chart.left + chart.right) / 2
      : chart.left + index * (chart.right - chart.left) / (points.length - 1),
    y: chart.bottom - point.quantity * (chart.bottom - chart.top) / maximum,
  }));
  const path = coordinates
    .map((point, index) => `${index === 0 ? "M" : "L"} ${point.x} ${point.y}`)
    .join(" ");
  const latest = coordinates[coordinates.length - 1];
  const previous = coordinates.length > 1
    ? coordinates[coordinates.length - 2]
    : null;

  return (
    <div className="panel" style={{ padding: 18 }}>
      <div className="toolbar" style={{ marginBottom: 8 }}>
        <label className="field">
          <span className="field-label">Resource</span>
          <select
            value={String(selectedResource.key)}
            onChange={(event) => setSelectedKey(event.target.value)}
          >
            {resources.map((resource) => (
              <option key={resource.key} value={String(resource.key)}>
                {humanize(resource.name ?? resource.key)}
              </option>
            ))}
          </select>
        </label>
        <div className="toolbar-spacer" />
        <Badge tone="green">Latest tick #{latest.tick}</Badge>
        <span className="muted">
          {formatNumber(latest.quantity)} {selectedResource.unit ?? "units"}
        </span>
      </div>
      <svg
        viewBox="0 0 900 260"
        role="img"
        aria-label={`${humanize(resourceKey)} quantity by simulation tick`}
        style={{ width: "100%", height: "auto", display: "block" }}
      >
        {[0, 0.5, 1].map((fraction) => {
          const y = chart.bottom - fraction * (chart.bottom - chart.top);
          return (
            <g key={fraction}>
              <line x1={chart.left} x2={chart.right} y1={y} y2={y} stroke="#213247" />
              <text x={chart.left - 12} y={y + 5} fill="#74899f" fontSize="14" textAnchor="end">
                {formatNumber(maximum * fraction)}
              </text>
            </g>
          );
        })}
        <line x1={chart.left} x2={chart.right} y1={chart.bottom} y2={chart.bottom} stroke="#52677e" />
        {coordinates.length > 1 && (
          <path d={path} fill="none" stroke="#53d8f5" strokeWidth="3" strokeLinejoin="round" />
        )}
        {previous && (
          <line
            x1={previous.x}
            y1={previous.y}
            x2={latest.x}
            y2={latest.y}
            stroke="#f5bf62"
            strokeWidth="5"
            strokeLinecap="round"
          />
        )}
        {coordinates.map((point) => (
          <circle
            key={point.tick}
            cx={point.x}
            cy={point.y}
            r={point.tick === latest.tick ? 7 : 4}
            fill={point.tick === latest.tick ? "#f5bf62" : "#53d8f5"}
          >
            <title>{`Tick ${point.tick}: ${formatNumber(point.quantity)}`}</title>
          </circle>
        ))}
        <text x={chart.left} y="248" fill="#91a4b9" fontSize="14">
          Tick #{coordinates[0].tick}
        </text>
        <text x={chart.right} y="248" fill="#91a4b9" fontSize="14" textAnchor="end">
          Tick #{latest.tick}
        </text>
      </svg>
      <div className="event-meta">Each point is a saved end-of-turn snapshot; the latest tick segment is highlighted.</div>
    </div>
  );
}
function Resources({ items, snapshots = [], onDetails }) {
  return (
    <>
      <Section title="Resource Trend by Tick">
        <ResourceTrend resources={items} snapshots={snapshots} />
      </Section>
      <Section title="Resource Inventory" count={items.length}>
        {items.length === 0 ? (
          <div className="panel">
            <Empty>No resource telemetry available.</Empty>
          </div>
        ) : (
          <div className="resource-grid">
            {items.map((resource, index) => (
              <ResourceCard
                key={resource.key ?? index}
                resource={resource}
                onDetails={onDetails}
              />
            ))}
          </div>
        )}
      </Section>
    </>
  );
}
function Colonists({ items, onDetails }) {
  return (
    <Section
      title="Colony Personnel"
      count={items.length}
    >
      <div className="panel table-wrap">
        {items.length === 0 ? (
          <Empty>No colonist records available.</Empty>
        ) : (
          <table>
            <thead>
              <tr>
                <th>Colonist</th>
                <th>Profession</th>
                <th>Health</th>
                <th>Psychological state</th>
                <th>Status</th>
                <th>Profile</th>
              </tr>
            </thead>
            <tbody>
              {items.map((colonist, index) => {
                const name =
                  colonist.name ??
                  colonist.key ??
                  "Unknown";
                const health = numeric(
                  colonist.health
                );
                const psychological =
                  colonist.psychological_condition ??
                  colonist.psychological_state ??
                  colonist.mental_health ??
                  colonist.morale;
                const status =
                  colonist.status ??
                  colonist.derived_status ??
                  (
                    health === null
                      ? "Unknown"
                      : health <= 0
                        ? "Deceased"
                        : "Alive"
                  );
                const statusTone =
                  health === null
                    ? ""
                    : health <= 0
                      ? "red"
                      : health <= 50
                        ? "yellow"
                        : "green";
                return (
                  <tr key={colonist.key ?? index}>
                    <td>
                      <div className="person">
                        <div
                          className="avatar"
                          role="img"
                          aria-label={`${name} portrait`}
                          style={spritePosition(index % 16)}
                        />
                        <div>
                          <div className="person-name">
                            {name}
                          </div>
                          <div className="person-key">
                            {colonist.key}
                          </div>
                        </div>
                      </div>
                    </td>
                    <td>
                      {humanize(colonist.profession)}
                    </td>
                    <td>
                      <MiniProgress
                        value={colonist.health}
                      />
                    </td>
                    <td>
                      <MiniProgress
                        value={psychological}
                      />
                    </td>
                    <td>
                      <Badge tone={statusTone}>
                        {humanize(status)}
                      </Badge>
                    </td>
                    <td>
                      <button
                        className="button small"
                        onClick={() => onDetails(colonist)}
                      >
                        View dossier ↗
                      </button>
                    </td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        )}
      </div>
    </Section>
  );
}
function Buildings({ items, onDetails }) {
  return (
    <Section
      title="Colony Infrastructure"
      count={items.length}
    >
      {items.length === 0 ? (
        <div className="panel">
          <Empty>No buildings registered.</Empty>
        </div>
      ) : (
        <div className="building-grid">
          {items.map((building, index) => {
            const condition = numeric(
              building.condition
            );
            const enabled = building.enabled;
            return (
              <article
                className="building-card"
                key={building.key ?? index}
              >
                <div className="building-header">
                  <div
                    className="building-art"
                    role="img"
                    aria-label={`${humanize(building.type)} illustration`}
                    style={spritePosition(BUILDING_SPRITES[building.type] ?? 0)}
                  />
                  <Badge
                    tone={
                      enabled === true
                        ? "green"
                        : enabled === false
                          ? "red"
                          : ""
                    }
                  >
                    {enabled === true
                      ? "Enabled"
                      : enabled === false
                        ? "Disabled"
                        : "Unknown"}
                  </Badge>
                </div>
                <h3 className="building-name">
                  {humanize(
                    building.name ??
                    building.key ??
                    building.type
                  )}
                </h3>
                <div className="building-type">
                  {humanize(building.type)}
                </div>
                <div className="building-stats">
                  <div className="building-stat">
                    <div className="building-stat-label">
                      Level
                    </div>
                    <div className="building-stat-value">
                      {formatNumber(building.level)}
                    </div>
                  </div>
                  <div className="building-stat">
                    <div className="building-stat-label">
                      Power priority
                    </div>
                    <div className="building-stat-value">
                      {formatNumber(building.priority)}
                    </div>
                  </div>
                </div>
                <div className="progress-label">
                  <span>Structural integrity</span>
                  <span
                    style={{ color: getTone(condition) }}
                  >
                    {condition === null
                      ? "—"
                      : `${formatNumber(condition)}%`}
                  </span>
                </div>
                <ProgressBar value={condition} />
                <button
                  className="button small"
                  style={{
                    width: "100%",
                    marginTop: 12,
                  }}
                  onClick={() => onDetails(building)}
                >
                  Building details ↗
                </button>
              </article>
            );
          })}
        </div>
      )}
    </Section>
  );
}
function DefeatReport({ evidence, loading, error, colonyName }) {
  if (loading && !evidence) {
    return <div className="defeat-report"><h3>Extinction cause report</h3><p>Loading complete mission history…</p></div>;
  }
  if (error && !evidence) {
    return <div className="defeat-report"><h3>Extinction cause report</h3><p role="alert">Mission history could not be loaded: {error}</p></div>;
  }
  if (!evidence) {
    return <div className="defeat-report"><h3>Extinction cause report</h3><p>Waiting for saved turn history…</p></div>;
  }

  const events = evidence.events ?? [];
  const snapshots = evidence.snapshots ?? [];
  const actions = evidence.actions ?? [];
  const deathEvents = events.filter((event) => (event.type ?? event.event_type) === "colonist_died");
  const deathTick = Math.max(...deathEvents.map((event) => numeric(event.tick) ?? 0), 0);
  const deathEvent = deathEvents.find((event) => numeric(event.tick) === deathTick);
  const snapshotByTick = new Map(snapshots.map((snapshot) => [numeric(snapshot.tick), snapshot]));
  const finalSnapshot = snapshotByTick.get(deathTick);
  const previousSnapshot = snapshotByTick.get(deathTick - 1);
  const finalPopulation = numeric(finalSnapshot?.population) ?? 0;
  const previousPopulation = numeric(previousSnapshot?.population);
  const finalResources = finalSnapshot?.resources ?? {};
  const shortages = events.filter((event) => ["oxygen_shortage", "water_shortage", "food_shortage"].includes(event.type ?? event.event_type));
  const shortageTurns = new Map();

  for (const event of shortages) {
    const tick = numeric(event.tick);
    const type = event.type ?? event.event_type;
    if (tick === null) continue;
    const entry = shortageTurns.get(tick) ?? {};
    entry[type] = numeric(event.amount) ?? 0;
    shortageTurns.set(tick, entry);
  }

  let fullNeedShortageTurns = 0;
  let estimatedHealthLossPerColonist = 0;
  const fullHealthLossTicks = [];
  for (const [tick, gaps] of shortageTurns) {
    const tickDeaths = deathEvents
      .filter((event) => numeric(event.tick) === tick)
      .reduce((total, event) => total + (numeric(event.amount) ?? 0), 0);
    // Snapshots store end-of-turn population, but shortage amounts describe needs before deaths.
    const population = (numeric(snapshotByTick.get(tick)?.population) ?? 0) + tickDeaths;
    if (population <= 0) continue;
    const waterMissingForAll = (gaps.water_shortage ?? 0) >= population;
    const foodMissingForAll = (gaps.food_shortage ?? 0) >= population * 10;
    let tickHealthLoss = 0;
    if (waterMissingForAll) tickHealthLoss += 15;
    if (foodMissingForAll) tickHealthLoss += 5;
    if (tickHealthLoss > 0) {
      fullNeedShortageTurns += 1;
      estimatedHealthLossPerColonist += tickHealthLoss;
      fullHealthLossTicks.push({ tick, damage: tickHealthLoss });
    }
  }

  const oxygenShortageAtDeath = events.some((event) =>
    numeric(event.tick) === deathTick && (event.type ?? event.event_type) === "oxygen_shortage"
  );
  const healthRecoveryPresent = snapshots.some((snapshot) =>
    (snapshot.buildings ?? []).some((building) => ["sick_bay", "multi_dome"].includes(building.type))
  );
  const actionByTick = new Map();
  for (const action of actions) {
    if (action.tool !== "advance_colony_turn") continue;
    const expectedVersion = numeric(action.details?.expected_version);
    if (expectedVersion === null) continue;
    const tick = expectedVersion + 1;
    if (tick > deathTick || tick < deathTick - 3) continue;
    actionByTick.set(tick, [...(actionByTick.get(tick) ?? []), action]);
  }

  const relevantTypes = new Set([
    "airlock_required", "oxygen_shortage", "water_shortage", "food_shortage",
    "power_shortage", "building_destroyed", "lightning_strike", "meteorite_strike",
    "stock_spoiled", "colonist_died",
  ]);
  const timelineTicks = new Set();
  for (const event of events) {
    const type = event.type ?? event.event_type;
    if (relevantTypes.has(type) && numeric(event.tick) <= deathTick) timelineTicks.add(numeric(event.tick));
  }
  for (const tick of actionByTick.keys()) timelineTicks.add(tick);
  const timeline = [...timelineTicks].sort((left, right) => left - right).map((tick) => ({
    tick,
    events: events.filter((event) => numeric(event.tick) === tick && relevantTypes.has(event.type ?? event.event_type)),
    actions: actionByTick.get(tick) ?? [],
  }));

  function describeEvent(event, population) {
    const type = event.type ?? event.event_type;
    const amount = numeric(event.amount) ?? 0;
    switch (type) {
      case "oxygen_shortage":
        return `Oxygen demand was short by ${formatNumber(amount)} units. Any oxygen deficit is immediately fatal to the colony.`;
      case "water_shortage":
        return `Water demand was short by ${formatNumber(amount)} deciliters${amount >= population ? `; the full ${formatNumber(population)}-deciliter demand was missed, costing 15 health per colonist` : "; each colonist without water loses 15 health"}.`;
      case "food_shortage":
        return `Food demand was short by ${formatNumber(amount)} points${amount >= population * 10 ? `; the full ${formatNumber(population * 10)}-point demand was missed, costing 5 health per colonist` : "; each missing 2 food points cost 1 health"}.`;
      case "power_shortage":
        return `${formatNumber(amount)} energy units of building demand could not be supplied; lower-priority powered operations may stop.`;
      case "airlock_required":
        return `No Airlock was operational; ${formatNumber(amount)} other building(s) could not operate.`;
      case "building_destroyed":
        return `Building ${event.building_key ?? "unknown"} was destroyed.`;
      case "lightning_strike":
      case "meteorite_strike":
        return `${humanize(type)} affected ${event.building_key ?? "the colony"}${amount > 0 ? ` (${formatNumber(amount)})` : ""}.`;
      case "stock_spoiled":
        return `${formatNumber(amount)} ${humanize(event.resource ?? "resource")} were lost to spoilage.`;
      case "colonist_died":
        return `${formatNumber(amount)} colonist(s) died; the colony population reached zero.`;
      default:
        return `${humanize(type)} (${formatNumber(amount)}).`;
    }
  }

  function describeAction(action) {
    const details = action.details ?? {};
    const plan = [];
    if (Number.isFinite(numeric(details.food_to_canteen))) {
      plan.push(`food allocation ${formatNumber(details.food_to_canteen)} points`);
    }
    for (const building of details.buildings ?? []) {
      if (!building || typeof building !== "object") continue;
      const key = building.key ?? "unknown building";
      if (building.enabled !== undefined && building.enabled !== null) {
        plan.push(`${key} ${building.enabled ? "enabled" : "disabled"}`);
      }
      if (building.repair === true) plan.push(`${key} repair requested`);
      if (Number.isFinite(numeric(building.priority))) plan.push(`${key} priority ${formatNumber(building.priority)}`);
    }
    const summary = action.description ?? action.result_description ?? action.tool ?? "Submitted a turn plan";
    return `${summary}${plan.length ? ` Plan details: ${plan.join("; ")}.` : ""}`;
  }

  const fatalResource = oxygenShortageAtDeath
    ? "The final turn recorded an oxygen shortage. Oxygen failure was the immediate cause of colony-wide death."
    : `The final turn recorded ${shortages.some((event) => numeric(event.tick) === deathTick && (event.type ?? event.event_type) === "water_shortage") ? "a water shortage" : "no water shortage"} and ${shortages.some((event) => numeric(event.tick) === deathTick && (event.type ?? event.event_type) === "food_shortage") ? "a food shortage" : "no food shortage"}. Oxygen was ${numeric(finalResources.oxygen?.quantity) !== null ? `${formatNumber(finalResources.oxygen.quantity)} units in storage after the turn` : "not recorded in the final snapshot"}.`;
  const deathCount = numeric(deathEvent?.amount) ?? previousPopulation ?? 0;

  return (
    <section className="defeat-report" aria-label="Extinction cause report">
      <h3>Extinction cause report</h3>
      <p><strong>{colonyName}</strong> was lost on tick {formatNumber(deathTick)}. The saved turn record reports {formatNumber(deathCount)} deaths; population fell from {previousPopulation === null ? "unknown" : formatNumber(previousPopulation)} to {formatNumber(finalPopulation)}.</p>
      <p>{fatalResource}</p>

      <div className="defeat-report-grid">
        {[
          ["Oxygen at end", finalResources.oxygen, "units"],
          ["Water at end", finalResources.water, "dL"],
          ["Food at end", finalResources.food, "points"],
          ["Energy at end", finalResources.energy, "units"],
          ["Water / food shortage turns", fullNeedShortageTurns, "recorded"],
          ["Estimated health loss", estimatedHealthLossPerColonist, "per colonist"],
        ].map(([label, value, unit]) => (
          <div className="defeat-report-stat" key={label}>
            <span>{label}</span>
            <strong>{value === undefined || value === null ? "Not recorded" : typeof value === "object" ? `Stock ${formatNumber(value.quantity)} ${unit} · +${formatNumber(value.production)} / −${formatNumber(value.consumption)}` : `${formatNumber(value)} ${unit}`}</strong>
          </div>
        ))}
      </div>

      {!oxygenShortageAtDeath && estimatedHealthLossPerColonist > 0 && (
        <ul className="defeat-cause-list" style={{ marginTop: 16 }}>
          <li>
            Reconstruction from the saved shortage events: full water and food shortfalls on {fullHealthLossTicks.map((item) => `tick ${formatNumber(item.tick)}`).join(", ")} account for {formatNumber(estimatedHealthLossPerColonist)} health loss per colonist ({fullHealthLossTicks.map((item) => `${formatNumber(item.damage)} on tick ${formatNumber(item.tick)}`).join(" + ")}).{healthRecoveryPresent ? " Health recovery buildings appear in the saved mission, so the exact health path cannot be reconstructed from resource events alone." : " With 100 starting health and no health-recovery buildings in the saved history, this is enough to deplete every colonist's health."}
          </li>
          <li>Below 40 health, colonists cannot work. The agent switched the canteen back on for the final turn, but that turn still recorded zero food and water consumption; the colony could not recover from the staffing collapse.</li>
        </ul>
      )}

      <h4>Recorded lead-up</h4>
      {timeline.length === 0 ? (
        <p>No persisted events are available to explain this defeat.</p>
      ) : (
        <ol className="defeat-timeline">
          {timeline.map(({ tick, events: tickEvents, actions: tickActions }) => {
            const tickSnapshot = snapshotByTick.get(tick);
            const deathsThisTick = tickEvents
              .filter((event) => (event.type ?? event.event_type) === "colonist_died")
              .reduce((total, event) => total + (numeric(event.amount) ?? 0), 0);
            const tickPopulation = (numeric(tickSnapshot?.population) ?? previousPopulation ?? 0) + deathsThisTick;
            return (
              <li key={tick}>
                <strong>Tick {formatNumber(tick)}{tick === deathTick ? " — final turn" : ""}</strong>
                {tickEvents.map((event, index) => (
                  <div key={`${event.id ?? event.type ?? event.event_type}-${index}`}>{describeEvent(event, tickPopulation)}</div>
                ))}
                {tickActions.map((action, index) => (
                  <div key={`${action.id ?? action.tool}-${index}`}>Agent action: {describeAction(action)} {action.result_description ? `Result: ${action.result_description}` : ""}</div>
                ))}
              </li>
            );
          })}
        </ol>
      )}
      <p className="defeat-evidence-note">Health by individual colonist was not saved in historical turn snapshots. Health-loss figures above are reconstructed from recorded shortage events and the published rules; the event timeline separates recorded facts from that reconstruction.</p>
      {error && <p role="alert">Some mission history could not be loaded: {error}</p>}
      {evidence.truncated && <p className="defeat-evidence-note">History loading reached its safety limit; older records are not included.</p>}
    </section>
  );
}
function Events({
  items,
  snapshots = [],
  page,
  onMore,
  snapshotPage,
  onMoreSnapshots,
  loading,
  snapshotsLoading,
  onDetails,
  preview = false,
}) {
  const newestFirst = [...items].sort((left, right) => {
    const tickOrder = (numeric(right.tick) ?? 0) - (numeric(left.tick) ?? 0);

    if (tickOrder !== 0) {
      return tickOrder;
    }

    return (numeric(right.id) ?? 0) - (numeric(left.id) ?? 0);
  });
  const newestSnapshots = [...snapshots].sort(
    (left, right) => (numeric(right.tick) ?? 0) - (numeric(left.tick) ?? 0)
  );
  const recordCount = items.length + newestSnapshots.length;

  return (
    <Section
      title="Simulation Event Log"
      count={recordCount}
    >
      <div className="panel">
        {recordCount === 0 ? (
          <Empty>No simulation events recorded.</Empty>
        ) : (
          <>
            {newestSnapshots.length > 0 && (
              <>
                <div className="event-section-title">Turn resource flows</div>
                {newestSnapshots.map((snapshot) => {
                  const resources = snapshot.resources ?? {};
                  const flows = Object.entries(resources)
                    .map(([key, resource]) => ({
                      key,
                      production: numeric(resource.production) ?? 0,
                      consumption: numeric(resource.consumption) ?? 0,
                      quantity: numeric(resource.quantity),
                    }))
                    .filter((resource) => resource.production > 0 || resource.consumption > 0);

                  return (
                    <div className="tick-flow" key={`tick-${snapshot.tick}`}>
                      <div className="tick-flow-heading">
                        <span>
                          Tick {formatNumber(snapshot.tick)} · {formatNumber(snapshot.population)} colonists
                        </span>
                        <span className="event-meta">
                          {snapshot.created_at ?? ""}
                        </span>
                      </div>
                      {flows.length === 0 ? (
                        <div className="event-message">No resource production or consumption this turn.</div>
                      ) : (
                        <div className="tick-flow-list">
                          {flows.map((resource) => (
                            <div className="tick-flow-item" key={resource.key}>
                              <strong>{humanize(resource.key)}</strong>
                              <span>
                                {resource.production > 0 && (
                                  <span className="positive">
                                    Produced +{formatNumber(resource.production)}{" "}
                                  </span>
                                )}
                                {resource.consumption > 0 && (
                                  <span className="negative">
                                    Consumed −{formatNumber(resource.consumption)}{" "}
                                  </span>
                                )}
                                {resource.quantity !== null && (
                                  <span>
                                    · Stock {formatNumber(resource.quantity)}
                                  </span>
                                )}
                              </span>
                            </div>
                          ))}
                        </div>
                      )}
                    </div>
                  );
                })}
                {!preview && snapshotPage?.has_more && (
                  <div className="pagination">
                    <button
                      className="button"
                      disabled={snapshotsLoading}
                      onClick={onMoreSnapshots}
                    >
                      {snapshotsLoading ? "Loading..." : "Load older tick summaries ↓"}
                    </button>
                  </div>
                )}
              </>
            )}
            {newestFirst.length > 0 && (
              <div className="event-section-title">Alerts and incidents</div>
            )}
            {newestFirst.map((event, index) => {
              const type =
                event.type ??
                event.event_type ??
                event.code ??
                "Simulation event";
              const severity = String(
                event.severity ??
                event.level ??
                ""
              ).toLowerCase();
              const markerClass =
                ["error", "critical", "danger"].includes(
                  severity
                )
                  ? "danger"
                  : ["warning", "warn"].includes(severity)
                    ? "warn"
                    : "";
              return (
                <div
                  className="event"
                  key={event.id ?? index}
                >
                  <div
                    className={`event-marker ${markerClass}`}
                  />
                  <div className="event-content">
                    <div className="event-title">
                      {humanize(type)}
                    </div>
                    {event.message && (
                      <div className="event-message">
                        {displayValue(event.message)}
                      </div>
                    )}
                    <div className="event-meta">
                      {event.tick !== undefined && (
                        <>TICK {event.tick} · </>
                      )}
                      {event.id !== undefined && (
                        <>EVENT #{event.id} · </>
                      )}
                      {event.created_at ??
                        event.timestamp ??
                        ""}
                    </div>
                  </div>
                  <button
                    className="button small"
                    onClick={() => onDetails(event)}
                  >
                    Details ↗
                  </button>
                </div>
              );
            })}
          </>
        )}
        {!preview && page?.has_more && (
          <div className="pagination">
            <button
              className="button"
              disabled={loading}
              onClick={onMore}
            >
              {loading
                ? "Loading..."
                : "Load older events ↓"}
            </button>
          </div>
        )}
      </div>
    </Section>
  );
}
function AgentActions({ items, page, onMore, loading, onDetails }) {
  return (
    <Section title="Agent Action Log" count={items.length}>
      <div className="panel">
        {items.length === 0 ? (
          <Empty>No MCP tool calls recorded for this colony.</Empty>
        ) : (
          items.map((action) => {
            const tone = action.status === "succeeded"
              ? "green"
              : action.status === "failed" ? "red" : "yellow";
            const marker = tone === "red"
              ? "danger"
              : tone === "yellow" ? "warn" : "";
            return (
              <div className="event" key={action.id}>
                <div className={`event-marker ${marker}`} />
                <div className="event-content">
                  <div className="event-title">{action.description}</div>
                  <div className="event-message">
                    {action.result_description ?? "Call is still running."}
                  </div>
                  <div className="event-meta">
                    {humanize(action.status)} · {action.tool} · {action.created_at ?? ""}
                  </div>
                </div>
                <button className="button small" onClick={() => onDetails(action)}>
                  Details ↗
                </button>
              </div>
            );
          })
        )}
        {page?.has_more && (
          <div className="pagination">
            <button className="button" disabled={loading} onClick={onMore}>
              {loading ? "Loading..." : "Load older actions ↓"}
            </button>
          </div>
        )}
      </div>
    </Section>
  );
}
function Snapshots({
  items,
  page,
  onMore,
  loading,
  onDetails,
}) {
  return (
    <Section
      title="Historical Colony Snapshots"
      count={items.length}
    >
      <div className="panel">
        {items.length === 0 ? (
          <Empty>No historical snapshots available.</Empty>
        ) : (
          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Tick</th>
                  <th>Version</th>
                  <th>Population</th>
                  <th>Morale</th>
                  <th>Buildings</th>
                  <th>Snapshot</th>
                </tr>
              </thead>
              <tbody>
                {items.map((snapshot, index) => {
                  const state =
                    snapshot.state ??
                    snapshot.snapshot ??
                    snapshot;
                  const colony =
                    state.colony ?? state;
                  const buildings =
                    state.buildings ??
                    colony.buildings;
                  return (
                    <tr key={snapshot.tick ?? index}>
                      <td className="cyan">
                        #{formatNumber(
                          snapshot.tick ??
                          state.world?.tick ??
                          state.tick
                        )}
                      </td>
                      <td>
                        {formatNumber(
                          snapshot.version ??
                          state.world?.version ??
                          state.version
                        )}
                      </td>
                      <td>
                        {formatNumber(colony.population)}
                      </td>
                      <td>
                        <MiniProgress
                          value={colony.morale}
                        />
                      </td>
                      <td>
                        {buildings === undefined
                          ? "—"
                          : normalizeCollection(
                              buildings
                            ).length}
                      </td>
                      <td>
                        <button
                          className="button small"
                          onClick={() => onDetails(snapshot)}
                        >
                          Inspect ↗
                        </button>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}
        {page?.has_more && (
          <div className="pagination">
            <button
              className="button"
              disabled={loading}
              onClick={onMore}
            >
              {loading
                ? "Loading..."
                : "Load older snapshots ↓"}
            </button>
          </div>
        )}
      </div>
    </Section>
  );
}
function DetailModal({ data, onClose }) {
  useEffect(() => {
    if (!data) {
      return;
    }
    const handleKey = (event) => {
      if (event.key === "Escape") {
        onClose();
      }
    };
    window.addEventListener("keydown", handleKey);
    return () => {
      window.removeEventListener("keydown", handleKey);
    };
  }, [data, onClose]);
  if (!data) {
    return null;
  }
  const title =
    data.name ??
    data.key ??
    data.type ??
    data.event_type ??
    (
      data.tick !== undefined
        ? `Snapshot #${data.tick}`
        : "Telemetry details"
    );
  return (
    <div
      className="modal-backdrop"
      onClick={onClose}
    >
      <div
        className="modal"
        role="dialog"
        aria-modal="true"
        aria-label={String(title)}
        onClick={(event) => event.stopPropagation()}
      >
        <div className="modal-header">
          <h2>{humanize(title)}</h2>
          <button
            className="button small"
            onClick={onClose}
          >
            Close ✕
          </button>
        </div>
        <div className="modal-body">
          {Object.entries(data).map(([key, value]) => (
            <div className="detail-row" key={key}>
              <div className="detail-label">
                {humanize(key)}
              </div>
              <div className="detail-value">
                {displayValue(value)}
              </div>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}
function deduplicate(items, getId) {
  const seen = new Set();
  return items.filter((item) => {
    const id = getId(item);
    if (id === undefined || id === null) {
      return true;
    }
    const key = String(id);
    if (seen.has(key)) {
      return false;
    }
    seen.add(key);
    return true;
  });
}
export default function App() {
  const [worlds, setWorlds] = useState([]);
  const [colonies, setColonies] = useState([]);
  const [worldKey, setWorldKey] = useState("");
  const [colonyKey, setColonyKey] = useState("");
  const [state, setState] = useState(null);
  const [events, setEvents] = useState([]);
  const [agentActions, setAgentActions] = useState([]);
  const [snapshots, setSnapshots] = useState([]);
  const [defeatEvidence, setDefeatEvidence] = useState(null);
  const [defeatEvidenceLoading, setDefeatEvidenceLoading] = useState(false);
  const [defeatEvidenceError, setDefeatEvidenceError] = useState("");
  const [eventPage, setEventPage] = useState(null);
  const [agentActionPage, setAgentActionPage] = useState(null);
  const [snapshotPage, setSnapshotPage] = useState(null);
  const [activeTab, setActiveTab] = useState("overview");
  const [autoRefresh, setAutoRefresh] = useState(true);
  const [refreshKey, setRefreshKey] = useState(0);
  const [worldsLoading, setWorldsLoading] = useState(true);
  const [coloniesLoading, setColoniesLoading] = useState(false);
  const [stateLoading, setStateLoading] = useState(false);
  const [historyLoading, setHistoryLoading] = useState(false);
  const [eventsLoading, setEventsLoading] = useState(false);
  const [snapshotsLoading, setSnapshotsLoading] = useState(false);
  const [worldsError, setWorldsError] = useState("");
  const [coloniesError, setColoniesError] = useState("");
  const [stateError, setStateError] = useState("");
  const [historyError, setHistoryError] = useState("");
  const [lastUpdated, setLastUpdated] = useState(null);
  const [details, setDetails] = useState(null);
  const [startDialogOpen, setStartDialogOpen] = useState(false);
  const [missionSettings, setMissionSettings] = useState(null);
  const [missionSettingsDefaults, setMissionSettingsDefaults] = useState(null);
  const [missionPreset, setMissionPreset] = useState("standard");
  const [missionSettingsLoading, setMissionSettingsLoading] = useState(false);
  const [startPending, setStartPending] = useState(false);
  const [startError, setStartError] = useState("");
  const [deleteTarget, setDeleteTarget] = useState(null);
  const [deleteConfirmation, setDeleteConfirmation] = useState("");
  const [deletePending, setDeletePending] = useState(false);
  const [deleteError, setDeleteError] = useState("");
  const [loadedStatePath, setLoadedStatePath] = useState("");
  const [loadedHistoryPath, setLoadedHistoryPath] = useState("");
  const basePath =
    worldKey && colonyKey
      ? `/worlds/${encodeURIComponent(worldKey)}` +
        `/colonies/${encodeURIComponent(colonyKey)}`
      : "";
  const currentState =
    loadedStatePath === basePath
      ? state
      : null;
  const currentEvents =
    loadedHistoryPath === basePath
      ? events
      : [];
  const currentAgentActions =
    loadedHistoryPath === basePath
      ? agentActions
      : [];
  const currentSnapshots =
    loadedHistoryPath === basePath
      ? snapshots
      : [];
  const observedWorldStatus = currentState?.world?.status ?? currentState?.data?.world?.status;
  const closeDetails = useCallback(() => {
    setDetails(null);
  }, []);
  useEffect(() => {
    const controller = new AbortController();
    async function loadWorlds() {
      setWorldsLoading(true);
      setWorldsError("");
      try {
        const result = await fetchAll(
          "/worlds",
          "worlds",
          controller.signal
        );
        if (controller.signal.aborted) {
          return;
        }
        setWorlds(result);
        setWorldKey((previous) => {
          const exists = result.some(
            (item) => String(getKey(item)) === previous
          );
          return exists
            ? previous
            : String(getKey(result[0]) ?? "");
        });
      } catch (error) {
        if (!controller.signal.aborted) {
          setWorldsError(errorMessage(error));
        }
      } finally {
        if (!controller.signal.aborted) {
          setWorldsLoading(false);
        }
      }
    }
    loadWorlds();
    return () => controller.abort();
  }, [refreshKey]);
  useEffect(() => {
    if (!worldKey) {
      setColonies([]);
      setColonyKey("");
      return;
    }
    const controller = new AbortController();
    async function loadColonies() {
      setColoniesLoading(true);
      setColoniesError("");
      try {
        const result = await fetchAll(
          `/worlds/${encodeURIComponent(worldKey)}/colonies`,
          "colonies",
          controller.signal
        );
        if (controller.signal.aborted) {
          return;
        }
        setColonies(result);
        setColonyKey((previous) => {
          const exists = result.some(
            (item) => String(getKey(item)) === previous
          );
          return exists
            ? previous
            : String(getKey(result[0]) ?? "");
        });
      } catch (error) {
        if (!controller.signal.aborted) {
          setColoniesError(errorMessage(error));
        }
      } finally {
        if (!controller.signal.aborted) {
          setColoniesLoading(false);
        }
      }
    }
    loadColonies();
    return () => controller.abort();
  }, [worldKey, refreshKey]);
  useEffect(() => {
    if (!basePath) {
      return;
    }
    const controller = new AbortController();
    let inFlight = false;
    async function loadState() {
      if (inFlight) {
        return;
      }
      inFlight = true;
      setStateLoading(true);
      try {
        const result = await apiGet(
          basePath,
          {},
          controller.signal
        );
        if (controller.signal.aborted) {
          return;
        }
        setState(result);
        setLoadedStatePath(basePath);
        setLastUpdated(new Date());
        setStateError("");
      } catch (error) {
        if (!controller.signal.aborted) {
          setStateError(errorMessage(error));
        }
      } finally {
        inFlight = false;
        if (!controller.signal.aborted) {
          setStateLoading(false);
        }
      }
    }
    loadState();
    const interval = autoRefresh
      ? setInterval(loadState, REFRESH_INTERVAL)
      : null;
    return () => {
      controller.abort();
      if (interval) {
        clearInterval(interval);
      }
    };
  }, [basePath, autoRefresh, refreshKey]);
  useEffect(() => {
    if (!basePath) {
      return;
    }
    const controller = new AbortController();
    let historyInFlight = false;
    async function loadHistory() {
      if (historyInFlight) {
        return;
      }
      historyInFlight = true;
      setHistoryLoading(true);
      setHistoryError("");
      try {
        const results = await Promise.allSettled([
          apiGet(
            `${basePath}/events`,
            { limit: PAGE_SIZE },
            controller.signal
          ),
          apiGet(
            `${basePath}/snapshots`,
            { limit: PAGE_SIZE },
            controller.signal
          ),
          apiGet(
            `${basePath}/agent-actions`,
            { limit: PAGE_SIZE },
            controller.signal
          ),
        ]);
        if (controller.signal.aborted) {
          return;
        }
        const [eventResult, snapshotResult, agentActionResult] = results;
        const errors = [];
        if (eventResult.status === "fulfilled") {
          setEvents(
            extractList(eventResult.value, "events")
          );
          setEventPage(getPage(eventResult.value));
        } else {
          setEvents([]);
          setEventPage(null);
          errors.push(
            `Events: ${errorMessage(eventResult.reason)}`
          );
        }
        if (snapshotResult.status === "fulfilled") {
          setSnapshots(
            extractList(snapshotResult.value, "snapshots")
          );
          setSnapshotPage(
            getPage(snapshotResult.value)
          );
        } else {
          setSnapshots([]);
          setSnapshotPage(null);
          errors.push(
            `Snapshots: ${errorMessage(snapshotResult.reason)}`
          );
        }
        if (agentActionResult.status === "fulfilled") {
          setAgentActions(extractList(agentActionResult.value, "agent_actions"));
          setAgentActionPage(getPage(agentActionResult.value));
        } else {
          setAgentActions([]);
          setAgentActionPage(null);
          errors.push(`Agent actions: ${errorMessage(agentActionResult.reason)}`);
        }
        setLoadedHistoryPath(basePath);
        setHistoryError(errors.join(" | "));
      } finally {
        historyInFlight = false;
        if (!controller.signal.aborted) {
          setHistoryLoading(false);
        }
      }
    }
    loadHistory();
    const interval = autoRefresh
      ? setInterval(loadHistory, REFRESH_INTERVAL)
      : null;
    return () => {
      controller.abort();
      if (interval) {
        clearInterval(interval);
      }
    };
  }, [basePath, autoRefresh, refreshKey]);
  useEffect(() => {
    if (!basePath || observedWorldStatus !== "defeated") {
      setDefeatEvidence(null);
      setDefeatEvidenceError("");
      return;
    }
    const controller = new AbortController();
    async function loadDefeatEvidence() {
      setDefeatEvidenceLoading(true);
      setDefeatEvidenceError("");
      const results = await Promise.allSettled([
        fetchAllBefore(`${basePath}/events`, "events", "before_id", controller.signal),
        fetchAllBefore(`${basePath}/snapshots`, "snapshots", "before_tick", controller.signal),
        apiGet(`${basePath}/agent-actions`, { limit: 100 }, controller.signal),
      ]);
      if (controller.signal.aborted) return;
      const [eventResult, snapshotResult, actionResult] = results;
      const errors = [];
      if (eventResult.status === "rejected") errors.push(`Events: ${errorMessage(eventResult.reason)}`);
      if (snapshotResult.status === "rejected") errors.push(`Snapshots: ${errorMessage(snapshotResult.reason)}`);
      if (actionResult.status === "rejected") errors.push(`Agent actions: ${errorMessage(actionResult.reason)}`);
      setDefeatEvidence({
        events: eventResult.status === "fulfilled" ? eventResult.value : currentEvents,
        snapshots: snapshotResult.status === "fulfilled" ? snapshotResult.value : currentSnapshots,
        actions: actionResult.status === "fulfilled" ? extractList(actionResult.value, "agent_actions") : currentAgentActions,
        truncated: false,
      });
      setDefeatEvidenceError(errors.join(" | "));
      setDefeatEvidenceLoading(false);
    }
    loadDefeatEvidence().catch((error) => {
      if (!controller.signal.aborted) {
        setDefeatEvidenceError(errorMessage(error));
        setDefeatEvidenceLoading(false);
      }
    });
    return () => controller.abort();
  }, [basePath, observedWorldStatus, refreshKey]);
  const payload =
    currentState?.data ??
    currentState ??
    {};
  const world = payload.world ?? {};
  const colony = payload.colony ?? {};
  const colonists = normalizeCollection(
    payload.colonists ??
    colony.colonists
  );
  const inventory =
    payload.inventory ??
    colony.inventory ??
    payload.resources ??
    colony.resources;
  const resources = normalizeCollection(
    inventory?.resources ??
    inventory
  );
  const buildings = normalizeCollection(
    payload.buildings ??
    colony.buildings
  );
  const population =
    colony.population ??
    payload.population ??
    (
      payload.colonists !== undefined ||
      colony.colonists !== undefined
        ? colonists.filter(
            (person) => numeric(person.health) > 0
          ).length
        : null
    );
  const morale =
    colony.morale ??
    payload.morale;
  const enabledBuildings = buildings.filter(
    (building) => building.enabled === true
  ).length;
  const criticalResources = resources.filter(
    (resource) => {
      const quantity = numeric(
        resource.quantity ??
        resource.amount ??
        resource.value
      );
      const capacity = numeric(
        resource.capacity ??
        resource.max_capacity
      );
      return (
        quantity !== null &&
        capacity !== null &&
        capacity > 0 &&
        quantity / capacity < 0.15
      );
    }
  ).length;
  async function loadMoreEvents() {
    if (
      eventsLoading ||
      !basePath ||
      loadedHistoryPath !== basePath ||
      !eventPage?.has_more ||
      eventPage.next_cursor == null
    ) {
      return;
    }
    setEventsLoading(true);
    try {
      const result = await apiGet(
        `${basePath}/events`,
        {
          limit: PAGE_SIZE,
          before_id: eventPage.next_cursor,
        }
      );
      // Ignore results if the selected colony changed.
      if (selectionRef.current !== basePath) {
        return;
      }
      setEvents((previous) =>
        deduplicate(
          [
            ...previous,
            ...extractList(result, "events"),
          ],
          (event) => event.id
        )
      );
      setEventPage(getPage(result));
    } catch (error) {
      if (selectionRef.current === basePath) {
        setHistoryError(errorMessage(error));
      }
    } finally {
      setEventsLoading(false);
    }
  }
  async function loadMoreSnapshots() {
    if (
      snapshotsLoading ||
      !basePath ||
      loadedHistoryPath !== basePath ||
      !snapshotPage?.has_more ||
      snapshotPage.next_cursor == null
    ) {
      return;
    }
    setSnapshotsLoading(true);
    try {
      const result = await apiGet(
        `${basePath}/snapshots`,
        {
          limit: PAGE_SIZE,
          before_tick: snapshotPage.next_cursor,
        }
      );
      if (selectionRef.current !== basePath) {
        return;
      }
      setSnapshots((previous) =>
        deduplicate(
          [
            ...previous,
            ...extractList(result, "snapshots"),
          ],
          (snapshot) => snapshot.tick
        )
      );
      setSnapshotPage(getPage(result));
    } catch (error) {
      if (selectionRef.current === basePath) {
        setHistoryError(errorMessage(error));
      }
    } finally {
      setSnapshotsLoading(false);
    }
  }
  async function loadMoreAgentActions() {
    if (
      eventsLoading ||
      !basePath ||
      loadedHistoryPath !== basePath ||
      !agentActionPage?.has_more ||
      agentActionPage.next_cursor == null
    ) {
      return;
    }
    setEventsLoading(true);
    try {
      const result = await apiGet(
        `${basePath}/agent-actions`,
        { limit: PAGE_SIZE, before_id: agentActionPage.next_cursor }
      );
      if (selectionRef.current !== basePath) return;
      setAgentActions((previous) =>
        deduplicate(
          [...previous, ...extractList(result, "agent_actions")],
          (action) => action.id
        )
      );
      setAgentActionPage(getPage(result));
    } catch (error) {
      if (selectionRef.current === basePath) setHistoryError(errorMessage(error));
    } finally {
      setEventsLoading(false);
    }
  }
  const selectionRef = React.useRef(basePath);
  useEffect(() => {
    selectionRef.current = basePath;
  }, [basePath]);
  const errors = [
    worldsError,
    coloniesError,
    stateError,
    historyError,
  ].filter(Boolean);
  const connected =
    Boolean(currentState) &&
    !stateError &&
    !worldsError &&
    !coloniesError;
  const loading =
    worldsLoading ||
    coloniesLoading ||
    stateLoading ||
    historyLoading;
  const selectedWorld = worlds.find(
    (item) => String(getKey(item)) === worldKey
  );
  const selectedColony = colonies.find(
    (item) => String(getKey(item)) === colonyKey
  );
  const colonyName =
    colony.name ??
    selectedColony?.name ??
    humanize(colonyKey || "No colony selected");
  const worldName =
    world.name ??
    selectedWorld?.name ??
    humanize(worldKey || "Unknown world");
  const terminalStatus = ["completed", "defeated"].includes(world.status)
    ? world.status
    : null;
  async function openNewMissionDialog() {
    setStartDialogOpen(true);
    setStartError("");
    setMissionSettingsLoading(true);
    setMissionSettings(null);
    try {
      const response = await fetch(`${API}/operator/settings`, {
        headers: {
          Accept: "application/json",
        },
      });
      const text = await response.text();
      const data = text ? JSON.parse(text) : null;
      if (!response.ok) {
        throw new Error(data?.error?.message ?? `HTTP ${response.status}`);
      }
      setMissionSettingsDefaults(data.settings);
      setMissionSettings(data.settings);
      setMissionPreset("standard");
    } catch (error) {
      setStartError(errorMessage(error));
    } finally {
      setMissionSettingsLoading(false);
    }
  }
  function updateMissionRecipe(building, section, field, value) {
    setMissionPreset("custom");
    setMissionSettings((current) => ({
      ...current,
      recipes: {
        ...current.recipes,
        [building]: {
          ...current.recipes[building],
          [section]: section === "inputs" || section === "outputs"
            ? { ...current.recipes[building][section], [field]: Number(value) }
            : Number(value),
        },
      },
    }));
  }
  function updateMissionWeather(field, value) {
    setMissionPreset("custom");
    setMissionSettings((current) => ({
      ...current,
      weather: { ...current.weather, [field]: Number(value) },
    }));
  }
  function applyMissionPreset(preset) {
    if (!missionSettingsDefaults) return;
    setMissionSettings(missionSettingsForPreset(missionSettingsDefaults, preset));
    setMissionPreset(preset);
  }
  function updateBuildingWear(value) {
    setMissionPreset("custom");
    setMissionSettings((current) => ({
      ...current,
      building_condition_loss_per_turn: Number(value),
    }));
  }
  const stormTiming = missionSettings?.weather;
  const stormTimingInvalid = Boolean(
    stormTiming && stormTiming.storm_start_hour + stormTiming.storm_duration_hours > stormTiming.storm_period_hours
  );
  function fitStormTimingToPeriod() {
    setMissionSettings((current) => {
      if (!current) return current;

      const period = Math.max(1, current.weather.storm_period_hours);
      const start = Math.min(Math.max(0, current.weather.storm_start_hour), period - 1);
      const duration = Math.min(Math.max(1, current.weather.storm_duration_hours), period - start);

      return {
        ...current,
        weather: {
          ...current.weather,
          storm_start_hour: start,
          storm_duration_hours: duration,
        },
      };
    });
  }
  async function startNewMission(event) {
    event.preventDefault();
    if (stormTimingInvalid) {
      setStartError("Adjust the storm timing so it fits inside the storm period before starting.");
      return;
    }
    setStartPending(true);
    setStartError("");
    const suffix = globalThis.crypto?.randomUUID?.().replace(/-/g, "")
      ?? `${Date.now().toString(36)}${Math.random().toString(36).slice(2, 10)}`;
    try {
      const response = await fetch(`${API}/operator/missions`, {
        method: "POST",
        headers: {
          Accept: "application/json",
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          scenario: "peaceful-start",
          run_key: `web-${suffix.slice(0, 24)}`,
          settings: missionSettings,
          agent_sessions_cleared: true,
        }),
      });
      const text = await response.text();
      const data = text ? JSON.parse(text) : null;
      if (!response.ok) {
        throw new Error(data?.error?.message ?? `HTTP ${response.status}`);
      }
      setStartDialogOpen(false);
      setMissionSettings(null);
      setWorldKey(data.world_key);
      setColonyKey("");
      setActiveTab("overview");
      setRefreshKey((previous) => previous + 1);
    } catch (error) {
      setStartError(errorMessage(error));
    } finally {
      setStartPending(false);
    }
  }
  function openDeleteDialog(kind) {
    const target = kind === "world" ? selectedWorld : selectedColony;
    if (!target) return;
    setDeleteTarget({ kind, key: String(getKey(target)), name: target.name ?? humanize(getKey(target)) });
    setDeleteConfirmation("");
    setDeleteError("");
  }
  async function deleteSelectedSave(event) {
    event.preventDefault();
    if (!deleteTarget || deleteConfirmation !== deleteTarget.name) return;
    setDeletePending(true);
    setDeleteError("");
    const path = deleteTarget.kind === "world"
      ? `/operator/worlds/${encodeURIComponent(worldKey)}`
      : `/operator/worlds/${encodeURIComponent(worldKey)}/colonies/${encodeURIComponent(colonyKey)}`;
    try {
      const response = await fetch(`${API}${path}`, {
        method: "DELETE",
        headers: { Accept: "application/json", "Content-Type": "application/json" },
        body: JSON.stringify({ confirmation: deleteConfirmation }),
      });
      const text = await response.text();
      const data = text ? JSON.parse(text) : null;
      if (!response.ok) throw new Error(data?.error?.message ?? `HTTP ${response.status}`);
      if (deleteTarget.kind === "world") {
        setWorldKey("");
        setColonyKey("");
      } else {
        setColonyKey("");
      }
      setState(null);
      setEvents([]);
      setAgentActions([]);
      setSnapshots([]);
      setLoadedStatePath("");
      setLoadedHistoryPath("");
      setDeleteTarget(null);
      setRefreshKey((previous) => previous + 1);
    } catch (error) {
      setDeleteError(errorMessage(error));
    } finally {
      setDeletePending(false);
    }
  }
  function renderOverview() {
    return (
      <>
        <div className="hero">
          <div className="planet" />
          <div className="hero-content">
            <div className="eyebrow">
              Extraterrestrial colony monitoring
            </div>
            <h1>{colonyName}</h1>
            <div className="hero-description">
              {worldName} / {humanize(world.status ?? "running")} campaign
            </div>
            <div className="hero-meta">
              <span>
                WORLD
                <strong>{worldKey}</strong>
              </span>
              <span>
                COLONY
                <strong>{colonyKey}</strong>
              </span>
              <span>
                TICK
                <strong>
                  {formatNumber(world.tick)}
                </strong>
              </span>
              <span>
                VERSION
                <strong>
                  {formatNumber(world.version)}
                </strong>
              </span>
            </div>
          </div>
        </div>
        <div className="metrics">
          <Metric
            label="Population"
            icon="♙"
            value={formatNumber(population)}
            description="Living colonists"
          />
          <Metric
            label="Colony morale"
            icon="♡"
            value={
              morale == null
                ? "—"
                : `${formatNumber(morale)}%`
            }
            description="Reported morale indicator"
            color={getTone(numeric(morale))}
          />
          <Metric
            label="Infrastructure"
            icon="▥"
            value={`${enabledBuildings}/${buildings.length}`}
            description="Enabled / total buildings"
          />
          <Metric
            label="Resource alerts"
            icon="⚠"
            value={criticalResources}
            description="Resources below 15% capacity"
            color={
              criticalResources > 0
                ? "#f5bf62"
                : "#48d6a0"
            }
          />
        </div>
        <Resources
          items={resources}
          snapshots={currentSnapshots}
          onDetails={setDetails}
        />
        <Buildings
          items={buildings}
          onDetails={setDetails}
        />
        <Colonists
          items={colonists}
          onDetails={setDetails}
        />
        <Events
          items={currentEvents.slice(0, 5)}
          onDetails={setDetails}
          preview
        />
      </>
    );
  }
  function renderContent() {
    if (activeTab === "wiki") {
      return <RulebookPage />;
    }
    if (!basePath) {
      return (
        <div className="panel">
          {loading ? (
            <div className="loading">
              ESTABLISHING CONNECTION...
            </div>
          ) : (
            <Empty>
              Select an available world and colony.
            </Empty>
          )}
        </div>
      );
    }
    if (!currentState) {
      return (
        <div className="panel">
          {stateLoading ? (
            <div className="loading">
              RECEIVING COLONY TELEMETRY...
            </div>
          ) : (
            <Empty>
              Colony telemetry is unavailable.
            </Empty>
          )}
        </div>
      );
    }
    switch (activeTab) {
      case "resources":
        return (
          <Resources
            items={resources}
            snapshots={currentSnapshots}
            onDetails={setDetails}
          />
        );
      case "colonists":
        return (
          <Colonists
            items={colonists}
            onDetails={setDetails}
          />
        );
      case "buildings":
        return (
          <Buildings
            items={buildings}
            onDetails={setDetails}
          />
        );
      case "events":
        return (
          <Events
            items={currentEvents}
            snapshots={currentSnapshots}
            page={
              loadedHistoryPath === basePath
                ? eventPage
                : null
            }
            snapshotPage={
              loadedHistoryPath === basePath
                ? snapshotPage
                : null
            }
            loading={eventsLoading || historyLoading}
            snapshotsLoading={snapshotsLoading || historyLoading}
            onMore={loadMoreEvents}
            onMoreSnapshots={loadMoreSnapshots}
            onDetails={setDetails}
          />
        );
      case "agent-actions":
        return (
          <AgentActions
            items={currentAgentActions}
            page={loadedHistoryPath === basePath ? agentActionPage : null}
            loading={eventsLoading || historyLoading}
            onMore={loadMoreAgentActions}
            onDetails={setDetails}
          />
        );
      case "snapshots":
        return (
          <Snapshots
            items={currentSnapshots}
            page={
              loadedHistoryPath === basePath
                ? snapshotPage
                : null
            }
            loading={snapshotsLoading || historyLoading}
            onMore={loadMoreSnapshots}
            onDetails={setDetails}
          />
        );
      case "telemetry":
        return (
          <Section
            title="Raw API Telemetry"
            action={
              <button
                className="button small"
                onClick={async () => {
                  try {
                    await navigator.clipboard.writeText(
                      JSON.stringify(
                        currentState,
                        null,
                        2
                      )
                    );
                  } catch {
                    setDetails(currentState);
                  }
                }}
              >
                Copy state JSON
              </button>
            }
          >
            <div className="panel">
              <pre className="raw-json">
                {JSON.stringify(
                  {
                    worlds,
                    colonies,
                    state: currentState,
                    events: currentEvents,
                    agent_actions: currentAgentActions,
                    snapshots: currentSnapshots,
                    pagination: {
                      events: eventPage,
                      agent_actions: agentActionPage,
                      snapshots: snapshotPage,
                    },
                  },
                  null,
                  2
                )}
              </pre>
            </div>
          </Section>
        );
      default:
        return renderOverview();
    }
  }
  return (
    <div className="space-app">
      <style>{CSS}</style>
      <header className="topbar">
        <div className="brand">
          <div className="brand-icon">◈</div>
          <div>
            <div className="brand-title">
              COLONY COMMAND
            </div>
            <div className="brand-subtitle">
              Deep Space Operations Network
            </div>
          </div>
        </div>
        <div className="connection">
          <span
            className={
              `connection-dot ${connected ? "" : "offline"}`
            }
          />
          {connected
            ? "TELEMETRY ONLINE"
            : loading
              ? "CONNECTING"
              : "TELEMETRY OFFLINE"}
        </div>
      </header>
      <div className="layout">
        <aside className="sidebar">
          <div className="sidebar-label">
            Mission control
          </div>
          {NAVIGATION.map((item) => (
            <button
              key={item.id}
              className={
                `nav-button ${
                  activeTab === item.id ? "active" : ""
                }`
              }
              onClick={() => setActiveTab(item.id)}
            >
              <span className="nav-icon">
                {item.icon}
              </span>
              {item.label}
            </button>
          ))}
          <div className="sidebar-footer">
            <div className="cyan">
              OPERATOR CONSOLE
            </div>
            <div>Mission restart requires operator access</div>
            <div>REST API v1</div>
            <div>Simulation time unaffected</div>
          </div>
        </aside>
        <main className="main">
          <div className="toolbar">
            <div className="field">
              <label htmlFor="world-select">
                World
              </label>
              <select
                id="world-select"
                value={worldKey}
                disabled={worldsLoading}
                onChange={(event) => {
                  setColonyKey("");
                  setColonies([]);
                  setWorldKey(event.target.value);
                  setDetails(null);
                  setStateError("");
                  setHistoryError("");
                }}
              >
                {worlds.length === 0 && (
                  <option value="">
                    No worlds
                  </option>
                )}
                {worlds.map((item) => (
                  <option
                    key={getKey(item)}
                    value={String(getKey(item))}
                  >
                    {item.name ??
                      humanize(getKey(item))}
                    {item.status && item.status !== "running"
                      ? ` — ${humanize(item.status)}`
                      : ""}
                  </option>
                ))}
              </select>
            </div>
            <div className="field">
              <label htmlFor="colony-select">
                Colony
              </label>
              <select
                id="colony-select"
                value={colonyKey}
                disabled={
                  coloniesLoading ||
                  !worldKey
                }
                onChange={(event) => {
                  setColonyKey(event.target.value);
                  setDetails(null);
                  setStateError("");
                  setHistoryError("");
                }}
              >
                {colonies.length === 0 && (
                  <option value="">
                    No colonies
                  </option>
                )}
                {colonies.map((item) => (
                  <option
                    key={getKey(item)}
                    value={String(getKey(item))}
                  >
                    {item.name ??
                      humanize(getKey(item))}
                  </option>
                ))}
              </select>
            </div>
            <div className="toolbar-spacer" />
            <label className="checkbox">
              <input
                type="checkbox"
                checked={autoRefresh}
                onChange={(event) =>
                  setAutoRefresh(event.target.checked)
                }
              />
              Auto-refresh
            </label>
            <button
              className="button primary"
              disabled={loading}
              onClick={() =>
                setRefreshKey((previous) => previous + 1)
              }
            >
              {loading
                ? "Synchronizing..."
                : "↻ Refresh telemetry"}
            </button>
            <button
              className="button"
              onClick={openNewMissionDialog}
            >
              Start new mission
            </button>
            <button className="button danger" disabled={!selectedColony} onClick={() => openDeleteDialog("colony")}>
              Delete station
            </button>
            <button className="button danger" disabled={!selectedWorld} onClick={() => openDeleteDialog("world")}>
              Delete world
            </button>
          </div>
          {errors.length > 0 && (
            <div className="error" role="alert">
              <strong>TELEMETRY WARNING</strong>
              {errors.map((error, index) => (
                <div key={index}>
                  {error}
                </div>
              ))}
            </div>
          )}
          {terminalStatus && (
            <section
              className={`terminal-banner ${terminalStatus === "defeated" ? "defeat" : ""}`}
              role="status"
              aria-live="polite"
            >
              <h2>
                {terminalStatus === "completed" ? "MISSION COMPLETE — VICTORY" : "MISSION FAILED — DEFEAT"}
              </h2>
              <p>
                {terminalStatus === "completed"
                  ? "A Starport was built. This campaign is complete."
                  : "No colonists remain alive. This campaign is complete."}
                {" "}Turn actions are closed. Start a new mission to play again.
              </p>
              {terminalStatus === "defeated" && (
                <DefeatReport
                  evidence={defeatEvidence}
                  loading={defeatEvidenceLoading || historyLoading}
                  error={defeatEvidenceError || historyError}
                  colonyName={colonyName}
                />
              )}
            </section>
          )}
          {renderContent()}
          <footer className="footer">
            <span>
              COLONY COMMAND SYSTEM / API V1
            </span>
            <span>
              LAST STATE SYNC:{" "}
              {lastUpdated
                ? lastUpdated.toLocaleTimeString()
                : "NOT CONNECTED"}
            </span>
          </footer>
        </main>
      </div>
      {startDialogOpen && (
        <div className="modal-backdrop">
          <section
            className="modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="start-mission-title"
          >
            <div className="modal-header">
              <h2 id="start-mission-title">Start a new mission?</h2>
            </div>
            <form className="modal-body" onSubmit={startNewMission}>
              <div className="operator-warning" role="note">
                <strong>Before starting, prepare your agents:</strong>
                <ul>
                  <li>Stop any running agent or n8n workflows for the current mission.</li>
                  <li>Clear the agents’ previous conversation or memory, or start fresh agent sessions.</li>
                  <li>After starting, point your agents to the new world and colony.</li>
                </ul>
                <span>The control panel cannot clear memory held by n8n or an AI provider. Existing colony saves remain available.</span>
              </div>
              <p>Choose the rules for the fresh mission below. Character profiles and starting population stay unchanged.</p>
              {missionSettingsLoading && <p role="status">Loading mission settings…</p>}
              {missionSettings && (
                <div className="mission-settings" style={{ marginTop: 18 }}>
                  <section className="settings-card">
                    <h3>Colony profile</h3>
                    <p>Choose a starting balance. You can adjust every value below before creating the mission.</p>
                    <div className="preset-grid" role="group" aria-label="Mission presets">
                      {MISSION_PRESETS.map((preset) => (
                        <button
                          className="preset-option"
                          type="button"
                          key={preset.key}
                          aria-pressed={missionPreset === preset.key}
                          onClick={() => applyMissionPreset(preset.key)}
                        >
                          <strong>{preset.title}</strong>
                          <span>{preset.description}</span>
                        </button>
                      ))}
                    </div>
                  </section>
                  <section className="settings-card">
                    <h3>Weather and hazards</h3>
                    <p className="storm-timing-note">
                      Storm start and duration are hours within each storm period. Leaving a timing field automatically adjusts the start or duration if they no longer fit.
                    </p>
                    {!stormTimingInvalid && stormTiming && (
                      <p className="storm-timing-note" role="status">
                        Current schedule: every {stormTiming.storm_period_hours} hours, starts at hour {stormTiming.storm_start_hour}, lasts {stormTiming.storm_duration_hours} hours.
                      </p>
                    )}
                    {stormTimingInvalid && (
                      <p className="storm-timing-warning" role="alert">
                        The storm does not fit inside this period. The start hour or duration will be adjusted when you leave a timing field.
                      </p>
                    )}
                    <div className="settings-group">
                      {[
                        ["storm_probability_percent", "Storm chance per period (%)"],
                        ["storm_period_hours", "Storm period (hours)"],
                        ["storm_start_hour", "Storm begins (hour in period)"],
                        ["storm_duration_hours", "Storm duration (hours)"],
                        ["storm_wind_multiplier", "Wind output multiplier"],
                        ["meteorite_probability_percent", "Meteorite chance per period (%)"],
                        ["meteorite_period_hours", "Meteorite period (hours)"],
                        ["first_meteorite_hour", "First meteorite (mission hour)"],
                      ].map(([field, label]) => (
                        <div className={`field ${stormTimingInvalid && ["storm_period_hours", "storm_start_hour", "storm_duration_hours"].includes(field) ? "invalid" : ""}`} key={field}>
                          <label htmlFor={`weather-${field}`}>{label}</label>
                          <input
                            id={`weather-${field}`}
                            type="number"
                            min={field.endsWith("probability_percent") ? 0 : field === "storm_start_hour" || field === "first_meteorite_hour" ? 0 : 1}
                            max={field.endsWith("probability_percent")
                              ? 100
                              : field === "storm_start_hour"
                                ? Math.max(0, missionSettings.weather.storm_period_hours - 1)
                                : field === "storm_duration_hours"
                                  ? Math.max(1, missionSettings.weather.storm_period_hours - missionSettings.weather.storm_start_hour)
                                  : 1000000}
                            step="1"
                            value={missionSettings.weather[field]}
                            onChange={(event) => updateMissionWeather(field, event.target.value)}
                            onBlur={
                              ["storm_period_hours", "storm_start_hour", "storm_duration_hours"].includes(field)
                                ? fitStormTimingToPeriod
                                : undefined
                            }
                            aria-invalid={stormTimingInvalid && ["storm_period_hours", "storm_start_hour", "storm_duration_hours"].includes(field)}
                          />
                        </div>
                      ))}
                    </div>
                  </section>
                  <section className="settings-card">
                    <h3>Building recipes</h3>
                    <div className="field">
                      <label htmlFor="building-condition-loss">Building condition loss per operating hour</label>
                      <input
                        id="building-condition-loss"
                        type="number"
                        min="0"
                        max="100"
                        step="1"
                        value={missionSettings.building_condition_loss_per_turn}
                        onChange={(event) => updateBuildingWear(event.target.value)}
                      />
                    </div>
                    {Object.entries(missionSettings.recipes)
                      .sort(([left], [right]) => humanize(left).localeCompare(humanize(right)))
                      .map(([building, recipe]) => (
                      <details key={building}>
                        <summary>{humanize(building)}</summary>
                        <div className="settings-fields">
                          <div className="field">
                            <label htmlFor={`${building}-energy`}>Energy use per level</label>
                            <input id={`${building}-energy`} type="number" min="0" max="1000000" step="1" value={recipe.energy_per_level} onChange={(event) => updateMissionRecipe(building, "energy_per_level", null, event.target.value)} />
                          </div>
                          <div className="field">
                            <label htmlFor={`${building}-battery`}>Battery transfer per level</label>
                            <input id={`${building}-battery`} type="number" min="0" max="1000000" step="1" value={recipe.battery_transfer_per_level} onChange={(event) => updateMissionRecipe(building, "battery_transfer_per_level", null, event.target.value)} />
                          </div>
                          {Object.entries(recipe.inputs).map(([resource, amount]) => (
                            <div className="field" key={`input-${resource}`}>
                              <label htmlFor={`${building}-input-${resource}`}>Input: {humanize(resource)}{GRAM_RESOURCES.has(resource) ? " (g)" : ""}</label>
                              <input id={`${building}-input-${resource}`} type="number" min="0" max="1000000" step="1" value={amount} onChange={(event) => updateMissionRecipe(building, "inputs", resource, event.target.value)} />
                            </div>
                          ))}
                          {Object.entries(recipe.outputs).map(([resource, amount]) => (
                            <div className="field" key={`output-${resource}`}>
                              <label htmlFor={`${building}-output-${resource}`}>Output: {humanize(resource)}{GRAM_RESOURCES.has(resource) ? " (g)" : ""}</label>
                              <input id={`${building}-output-${resource}`} type="number" min="0" max="1000000" step="1" value={amount} onChange={(event) => updateMissionRecipe(building, "outputs", resource, event.target.value)} />
                            </div>
                          ))}
                        </div>
                      </details>
                    ))}
                  </section>
                </div>
              )}
              {startError && <div className="error" role="alert">{startError}</div>}
              <div className="mission-confirm-actions">
                <button
                  className="button"
                  type="button"
                  disabled={startPending}
                  onClick={() => {
                    setStartDialogOpen(false);
                    setMissionSettings(null);
                    setStartError("");
                  }}
                >
                  No, cancel
                </button>
                <button className="button primary" type="submit" disabled={startPending || missionSettingsLoading || !missionSettings || stormTimingInvalid}>
                  {startPending ? "Starting mission…" : "Yes, start new mission"}
                </button>
              </div>
            </form>
          </section>
        </div>
      )}
      {deleteTarget && (
        <div className="modal-backdrop">
          <section className="modal" role="dialog" aria-modal="true" aria-labelledby="delete-save-title">
            <div className="modal-header">
              <h2 id="delete-save-title">Delete {deleteTarget.kind === "world" ? "world" : "station"}?</h2>
              <button className="button small" type="button" disabled={deletePending} onClick={() => setDeleteTarget(null)}>Cancel ✕</button>
            </div>
            <form className="modal-body" onSubmit={deleteSelectedSave}>
              <p>
                {deleteTarget.kind === "world"
                  ? `This permanently deletes “${deleteTarget.name}”, every station in it, all simulation history, and related agent action records.`
                  : `This permanently deletes station “${deleteTarget.name}”, its simulation history, and related agent action records. The world and other stations remain.`}
              </p>
              <p>This cannot be undone. Type the name exactly to confirm.</p>
              <div className="field">
                <label htmlFor="delete-confirmation">Name confirmation</label>
                <input id="delete-confirmation" type="text" autoComplete="off" value={deleteConfirmation} onChange={(event) => setDeleteConfirmation(event.target.value)} />
              </div>
              {deleteError && <div className="error" role="alert">{deleteError}</div>}
              <div className="mission-confirm-actions">
                <button className="button" type="button" disabled={deletePending} onClick={() => setDeleteTarget(null)}>Cancel</button>
                <button className="button danger" type="submit" disabled={deletePending || deleteConfirmation !== deleteTarget.name}>
                  {deletePending ? "Deleting…" : `Delete ${deleteTarget.kind === "world" ? "world" : "station"}`}
                </button>
              </div>
            </form>
          </section>
        </div>
      )}
      <DetailModal
        data={details}
        onClose={closeDetails}
      />
    </div>
  );
}
