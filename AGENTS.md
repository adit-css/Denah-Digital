
# AGENTS.md — DIGITAL SCHOOL MAP

<laravel-boost-guidelines>

# Laravel Application

This repository contains a Laravel application.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

Do not automatically install or upgrade PHP, Composer, or project dependencies.

The project previously used:
- PHP 8.3.13
- Laravel 13.33.0

Always check the actual installed versions before making changes.

## Agent Setup

Check whether Laravel Boost is already installed before attempting installation.

If Laravel Boost is not installed and its installation is necessary, explain the impact and ask the user before installing it.

If Boost is already installed, do not run its installation commands again unnecessarily.

Before making application changes, inspect the existing project guidelines and relevant Laravel Boost documentation when available.

</laravel-boost-guidelines>

---

# 1. PROJECT OVERVIEW

Project Name:
Digital School Map

School:
SMP Negeri 2 Denpasar

Project Directory:
D:\laragon\www\digital-school-map

Local Domain:
digital-school-map.test

Main Purpose:

Develop an editable digital school map using AI-assisted detection.

The system should detect and manage:

1. Rooms
2. Walls
3. Doors and openings

The final result should be a digital/vector-like map that can be edited, not merely a static image displayed as a background.

---

# 2. TECHNOLOGY STACK

Previously reported versions:

- Laravel 13.33.0
- PHP 8.3.13
- Tailwind CSS 4
- Vite 8
- Node.js 18.20.6 / 24.21.0
- npm 11.19.0

These are historical versions.

Always inspect the actual environment before changing dependencies or configurations.

Do not upgrade frameworks or packages without a clear reason and user approval.

---

# 3. PROJECT DEVELOPMENT RULES

These rules are mandatory.

## General Rules

1. Read `PROJECT_CONTEXT.md` before starting development work.
2. Inspect the actual repository before modifying code.
3. Never assume that historical information is still accurate.
4. Never invent routes, methods, database columns, relationships, or file paths.
5. Preserve existing functionality.
6. Avoid unnecessary refactoring.
7. Do not rewrite entire controllers when a targeted fix is sufficient.
8. Do not remove existing database records.
9. Do not run destructive migrations without explicit approval.
10. Never expose API keys, passwords, or `.env` secrets.
11. Do not use OpenRouter.
12. Verify changes before claiming that something works.

## Code Delivery

When the user requests code:

- Prefer complete files instead of disconnected code snippets.
- Clearly identify the file path.
- Explain what was changed.
- Include necessary imports and dependencies.
- Preserve existing functionality and coding conventions.
- Avoid omitting important parts of the implementation.

When editing files directly:

- Inspect the existing implementation first.
- Keep changes focused.
- Review the final diff.
- Report all modified files.

## Communication

The user prefers practical implementation over lengthy theoretical explanations.

When debugging:

1. Explain the actual cause.
2. Explain the solution.
3. Identify modified files.
4. Explain how to test the result.

Do not claim success without verification.

---

# 4. MAIN AI PIPELINE

The project's AI pipeline is:

ROOMS → WALLS → OPENINGS

Each stage depends on the previous stage.

## A. ROOM ANALYSIS

Controller:
`AiMapController`

Historical routes:
- `/ai/analyze`
- Corresponding apply route

Purpose:

Detect room areas from the original school map image.

Historical status:

- Room detection has worked successfully.
- The user evaluated the results at approximately 90%+ accuracy.
- The room analysis pipeline is considered stable.

IMPORTANT:

DO NOT MODIFY `AiMapController` OR THE ROOM ANALYSIS PIPELINE WITHOUT EXPLICIT USER APPROVAL.

Do not break existing room detection functionality while fixing other modules.

## B. WALL ANALYSIS

Controller:
`AiWallController`

Historical routes:
- `/ai/walls/analyze`
- Corresponding apply route

Purpose:

Detect walls using the original map image and room data.

Historical progress:

- Previously encountered CSRF 419 errors.
- Previously encountered JavaScript `addEventListener` errors caused by null elements.
- One successful analysis produced approximately 177 raw walls.
- After duplicate/noise cleanup, approximately 156 walls remained.
- Confidence was around 90%.
- Wall results were successfully applied and saved.
- Some previous issues involved overlay positioning and batch handling.

IMPORTANT:

Wall Analysis has previously worked.

Do not unnecessarily rewrite it.

Inspect the current implementation before making changes.

## C. OPENING ANALYSIS

Controller:
`AiOpeningController`

Agent:
`SchoolMapOpeningAnalyzer`

Historical routes:
- `/ai/openings/analyze`
- Corresponding apply route

Purpose:

Detect:

- Room doors
- Main gates
- Other visible openings

The analysis should consider:

- Original map image
- Existing room data
- Applied wall data

Historical implementation details:

- Previously used Gemini `gemini-3.5-flash-lite`.
- Timeout was previously set to 120 seconds.
- Coordinates were normalized from 0 to 100.
- Opening records were associated with rooms and walls.
- Deduplication previously considered opening type and rounded coordinates.

Always inspect the current implementation before relying on these details.

---

# 5. CURRENT PRIORITY: OPENING ANALYSIS

This is the main unfinished task.

Historical result from October 30, 2026:

```json
{
  "success": true,
  "message": "2 opening berhasil dianalisis.",
  "batch_id": "373f86ee-07d5-41f0-90bd-626ae7cc90a0",
  "opening_count": 2
}
```

Only two gates were detected:

- West gate
- East gate

Previously observed details:

- Room IDs: 397 and 398
- Wall ID: 1192
- X positions: approximately 18.2 and 75
- Side: bottom
- Confidence: approximately 0.95

## Main Problem

The AI detects only two gates.

However, the map contains additional doors and openings that should also be detected.

A successful API response does not mean the detection is complete.

The actual goal is to improve detection quality.

## Expected Results

Opening Analysis should:

1. Detect smaller room doors.
2. Detect other visible openings.
3. Produce accurate coordinates.
4. Associate openings with the correct walls.
5. Associate openings with the correct rooms.
6. Avoid duplicate detections.
7. Display accurate previews.
8. Save the correct results to the database.

Do not focus only on increasing the number of detections.

Accuracy and correct positioning are equally important.

---

# 6. OPENING ANALYSIS INVESTIGATION

One possible issue is that the complete map image makes smaller doors difficult for the AI to recognize.

Possible approaches to investigate:

- Divide the map into smaller overlapping image crops.
- Analyze each crop separately.
- Ensure that no map area is skipped.
- Convert crop-relative coordinates back to original map coordinates.
- Match detected openings to existing walls.
- Associate detected openings with appropriate rooms.
- Merge results from different crops.
- Perform accurate deduplication.

These are investigation directions, not confirmed solutions.

Inspect the existing architecture before implementing them.

Do not introduce unnecessary complexity if a simpler solution fixes the actual problem.

---

# 7. AI PROVIDERS

Previously discussed provider configuration:

- Groq as the primary provider.
- Gemini as the fallback provider.

IMPORTANT:

- Do not use OpenRouter.
- Inspect existing provider configuration before modifying it.
- Check which API keys and models are actually configured.
- Never display secret API keys.
- Do not change provider configuration without understanding the existing implementation.

---

# 8. IMPORTANT FILES TO INSPECT

Locate and inspect these files based on the actual repository structure:

- `app/Http/Controllers/Admin/AiOpeningController.php`
- `app/Ai/Agents/SchoolMapOpeningAnalyzer.php`
- `app/Http/Controllers/Admin/AiWallController.php`
- `app/Http/Controllers/Admin/AiMapController.php`
- `app/Models/Wall.php`
- Opening model
- Room model
- Related database migrations
- `routes/web.php`
- Relevant Blade views
- JavaScript responsible for preview and apply
- Original school map image

Do not assume that these paths or names are unchanged.

Search the repository if necessary.

## Historical Blade Error

A previous issue involved a Blade parse error:

`Unclosed '['`

It occurred around:

`resources/views/.../rooms/index.blade.php`

The opening bracket was reportedly around line 1143, with the parse error around line 1165.

This happened while adding persisted wall/opening layers.

Check whether the issue still exists before attempting to fix it.

---

# 9. DEBUGGING WORKFLOW

When investigating a bug, follow this order:

1. Inspect Git status.
2. Identify the affected route.
3. Inspect the controller.
4. Inspect the AI agent or analyzer.
5. Inspect the request payload.
6. Inspect the JSON response.
7. Inspect the JavaScript and Blade rendering.
8. Inspect database relationships and saved records.
9. Inspect relevant Laravel logs.
10. Identify the actual root cause.
11. Propose a focused solution.
12. Implement only after the user approves significant changes.
13. Test the implementation.
14. Review the final Git diff.

Follow the entire request lifecycle:

Route → Controller → AI Agent → JSON Response → Preview → Apply → Database → Map Rendering

Do not fix only one part while ignoring the rest of the pipeline.

---

# 10. DATABASE AND DATA SAFETY

The application contains important room, wall, and opening records.

Therefore:

- Do not delete existing records.
- Do not truncate tables.
- Do not reset the database.
- Do not run `migrate:fresh`.
- Do not execute destructive SQL.
- Do not change database schemas without approval.
- Do not overwrite existing map data unnecessarily.
- Preserve existing relationships and batch information.

If a database change is necessary, explain why and request approval first.

---

# 11. FRONTEND AND MAP RENDERING

The map must display the saved digital elements correctly.

Pay attention to:

- Coordinate normalization.
- Image dimensions.
- Scaling.
- Map container dimensions.
- Responsive rendering.
- Wall and opening alignment.
- Preview versus persisted data.
- Duplicate overlays.
- Layer visibility.
- Z-index and positioning.

Do not assume that correct database coordinates automatically guarantee correct visual positioning.

Verify the rendered result.

---

# 12. FIRST TASK FOR CODEX

Before modifying anything, read:

- `AGENTS.md`
- `PROJECT_CONTEXT.md`

Then perform a READ-ONLY AUDIT.

The task is to continue the previous Digital School Map development.

Focus on the Opening Analysis problem.

Perform these steps:

1. Check Git status.
2. Inspect the repository structure.
3. Find the actual Opening controller and AI agent.
4. Inspect analyze and apply routes.
5. Inspect Opening, Wall, and Room models.
6. Inspect related migrations.
7. Understand how Wall Analysis produces and stores coordinates.
8. Inspect Opening preview and JavaScript rendering.
9. Inspect how openings are saved.
10. Locate the original 2026 map image.
11. Inspect relevant Laravel logs and errors.

Then report:

- Current Opening Analysis architecture.
- Why only two gates may be detected.
- Potential root causes.
- Files that need modification.
- Proposed implementation plan.
- Risks to existing functionality.

Do not modify files during the initial audit.

Wait for the user's approval before significant implementation.

---

# 13. FINAL DEVELOPMENT OBJECTIVE

The final goal is a reliable Digital School Map system.

The AI pipeline should work consistently:

ROOM DETECTION
      ↓
WALL DETECTION
      ↓
DOOR AND OPENING DETECTION
      ↓
ACCURATE DIGITAL MAP

All detected elements must:

- Have accurate coordinates.
- Be associated with the correct rooms and walls.
- Avoid unnecessary duplicates.
- Be previewed correctly.
- Be saved correctly.
- Remain editable.

Preserve the existing working features throughout development.
