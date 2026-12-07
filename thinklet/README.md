# Thinklet

Thinklet is a Moodle activity plugin for creating short reflective learning sequences.

A Thinklet is not designed as a graded quiz. It is a compact pedagogical sequence made of blocks such as a stimulus, a reflective multiple-choice question, a short answer, an open response, a transition, or a reveal block. Its purpose is to prompt thinking, hesitation, comparison, reformulation, and metacognitive reflection.

## Moodle component

`mod_thinklet`

## Status

Version 1.0.2-beta. Supports Moodle 5.2.3 and later in the 5.2 branch, and Moodle 5.3.

## Main features

- Moodle activity module.
- Rich-text editable blocks.
- Embedded files through Moodle file areas.
- Sequential learner experience.
- Reflective feedback blocks.
- No grading and no stored learner responses.
- English and French language files.
- Privacy API declaration.
- Basic backup and restore support.
- HTML review export for block managers, including local raster images and MP3 audio. External media may still require a connection.

## Installation

1. Copy the `thinklet` directory into Moodle’s `mod/` directory.
2. Visit the Moodle administration notifications page.
3. Complete the plugin installation process.
4. Add a Thinklet activity to a course.

## Pedagogical intention

Thinklet is intended for small reflective learning moments: confronting a misleading rule, commenting on an AI-generated explanation, reformulating a concept, or moving from a first intuitive answer to a more nuanced understanding.

## Privacy

Thinklet does not store learners’ answers. Moodle can record activity views and track completion.

## License

GNU GPL v3 or later.
