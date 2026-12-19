## [v2.1.0] - 2026-12-19

### Security
- Slide images, voiceovers, poster images and video files are now only served to people who can open the activity: enrolled (or allowed in as a guest), the activity visible to them, and the "View slideshow" capability. Before, any logged-in user with a file link could download them. Files are also checked to belong to the same slideshow.

### Changed
- All text on the player, the teacher's voiceover panel, the settings form and the admin settings now comes from the language pack, so it can be translated.
- The player, the voiceover panel and the video and poster slides manager now run as JavaScript modules instead of script inside the page. They look and work the same.
- Deleting a video or poster slide now asks in a Moodle dialogue.
- The player slides itself on every Moodle version, so the "must watch" and "must listen" rules work the same on Moodle 4.x and 5.x.

### Fixed
- On Moodle 4.x, moving through the slides did not record progress, so "View all slides" completion was never reached.
- A slideshow with no slides no longer gives a JavaScript error.

## [v2.0.0] - 2026-12-09

### Changed
- New name: AI Slideshow with Voiceover is now the component mod_lmslabsslideshow (was mod_slideshow), because another plugin on the Moodle Marketplace already uses the name mod_slideshow. It installs as a new activity in mod/lmslabsslideshow.
- Moving from the old plugin: install this one on a site that has mod_slideshow and every existing slideshow becomes an activity of the new plugin in the same place, with the same course module id, so completion, links, logs and permission overrides stay. Slides, voiceovers, video and poster slides and learner progress move with it. Then uninstall the old AI Slideshow with Voiceover (mod_slideshow) from Site administration > Plugins > Plugins overview; it no longer holds any activities.
- Backups made with mod_slideshow restore only on a site that still has mod_slideshow. Make new backups after moving.
- The slideshow page no longer loads styles.css a second time without the theme (which broke the carousel arrow images).
- The privacy provider now describes learner progress and what is sent to LMS Labs, and supports export and deletion.

## 1.7.1 - 2026-12-07

### Changed
- Code-quality release: passes Moodle's plugin checks (coding style, documentation comments, stylesheet, JavaScript
  and templates). No changes to features or settings.
- The slideshow player's arrow icons are now regular image files instead of inline data URLs, and the player's
  colours and sizes no longer rely on `!important`.
- The player template documents its data with an example, so Moodle can check it.

### Fixed
- If a poster image for a video or poster slide cannot be saved, the reason is now shown in developer debugging
  instead of being silently ignored. Saving the slide itself still succeeds.

## [v1.7.0] - 2026-11-26

### Added
- Bring your own AI: with an LMS Labs Bring your own AI licence and Voice set to the site's own key in AI Grader Central Config, slide narration runs on the site's own AI instead of LMS Labs credits. The slide's text is read by the site's own Vision AI when that is set up, otherwise by LMS Labs free of credits. The service's narration route (reading, tidying and speaking a slide) is ported into the plugin and was checked against the service source on 12,500 randomised cases with identical results.
- The voiceover panel and the activity settings say when narration runs on the site's own AI and drop the per-slide credit cost.

## [v1.6.34] - 2026-11-24

### Fixed
- Fixed: adding or editing the activity failed on Moodle 4.0 to 4.2 with "Call to undefined method ... get_suffix()". The completion settings now use the 4.3+ field suffix only where Moodle has it.
- Fixed: "Undefined property: stdClass::$slideimages" warning when an AI Slideshow was created or updated without the edit form (web services, course tools, data generators). Slide images are only saved when the form sends them, and existing images are left alone.
- Added a test data generator, so the activity can be created by Moodle's automated tests and by demo and course-building tools. Tests cover creating, listing, deleting, backing up and restoring the activity.

## [v1.6.33] - 2026-11-05

### Fixed
- Moodle 5.3: opening an AI Slideshow no longer fails with "Coding error detected... The course_module_viewed event must define objectid and object table". The viewed event now declares its object table.
- Added the standard activity list page (index.php) and its instance-list-viewed event, so "all slideshows in this course" links no longer return 404.

## [v1.6.32] - 2026-10-29

### Fixed
- Moodle's “View the activity” completion now works alongside slide-completion rules: the activity records its viewed event and marks the module as viewed when a permitted user opens it.

## [v1.6.31] - 2026-08-29

### Changed
- RELEASE RECOVERY: Republished the reviewed authoritative source under a new immutable tag because the historical tag contained a different source tree. No functional changes.

# Changelog - mod_slideshow

