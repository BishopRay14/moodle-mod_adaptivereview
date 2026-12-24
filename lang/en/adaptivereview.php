<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * English language strings for Adaptive Review.
 *
 * @package   mod_adaptivereview
 * @copyright 2026 Peter Pleimfeldner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['activities'] = 'activities';
$string['adaptivereview:addinstance'] = 'Add a new Adaptive Review';
$string['adaptivereview:manageglobalrepository'] = 'Manage the global Adaptive Review repository';
$string['adaptivereview:view'] = 'View Adaptive Review';
$string['adaptivereviewname'] = 'Activity Name';
$string['addnewcard'] = 'Create repository card';
$string['addtoset'] = 'Add to set';
$string['answer'] = 'Answer';
$string['archive'] = 'Archive';
$string['archived'] = 'Archived';
$string['archiveset'] = 'Archive set';
$string['box0'] = 'New';
$string['box1'] = 'Beginner';
$string['box2'] = 'Learner';
$string['box3'] = 'Advanced';
$string['box4'] = 'Experienced';
$string['box5'] = 'Expert';
$string['cannotarchivesetinuse'] = 'This set is used by an activity and cannot be archived.';
$string['cardaddedtoset'] = 'Card added to the set.';
$string['cardarchived'] = 'Card archived. Mastery and attempt history were preserved.';
$string['cardorder'] = 'Card Order';
$string['cardorder_help'] = 'Determines whether cards are presented in a random order or sequentially as they were added.';
$string['cardorder_random'] = 'Random';
$string['cardorder_sequential'] = 'Sequential';
$string['cardremovedfromset'] = 'Card removed from the set. Its repository identity and mastery history were preserved.';
$string['cardrestored'] = 'Card restored.';
$string['category'] = 'Category';
$string['completion_all_mastered'] = 'All cards at mastery 5.0 or higher';
$string['completion_all_mastered_desc'] = 'Students must have every card in the set at mastery 5.0 or higher';
$string['completion_all_mastered_help'] = 'The activity is marked complete only when every card in the set has reached mastery 5.0 or higher. Cards reach 5.0 only after successful reviews spread over many months, so this is usually not reachable within one semester. Because cards keep returning for review, no card is ever permanently finished.';
$string['completion_min_cards_desc'] = 'Student must have at least this many cards at mastery 1.0 or higher:';
$string['completion_min_cards_help'] = 'A card counts once the student\'s mastery for it reaches 1.0. A single correct answer earns 0.5, so a card needs more than one successful review on separate days. Cards the student has not yet answered correctly do not count.';
$string['completion_min_items'] = 'Minimum cards at mastery 1.0 or higher';
$string['completion_min_items_help'] = 'A card counts once the student\'s mastery for it reaches 1.0. A single correct answer earns 0.5, so a card needs more than one successful review on separate days.';
$string['completion_min_mastered'] = 'Cards at mastery 5.0 or higher';
$string['completion_min_mastered_desc'] = 'Minimum number of cards that must reach mastery 5.0 or higher:';
$string['completion_min_mastered_help'] = 'The activity is marked complete when the student has at least this many cards at mastery 5.0 or higher. Cards reach 5.0 only after successful reviews spread over many months, so this is usually not reachable within one semester.';
$string['createset'] = 'Create set';
$string['csvimportcolumns'] = 'Use Question and Answer columns, or upload a Cerego set export. Supported Cerego text, audio, image, sequence, region, and multiple-answer content will be converted and copied into Moodle.';
$string['csvexportbutton'] = 'Export set as CSV';
$string['csvimportconfirm'] = 'Import these cards';
$string['csvimportdescription'] = 'Upload a UTF-8 CSV file or Cerego set export, review every converted card, then confirm the import.';
$string['csvimportdownloadtemplate'] = 'Download CSV template';
$string['csvimportemptyfile'] = 'The CSV file is empty.';
$string['csvimportfile'] = 'CSV file';
$string['csvimportfilesize'] = 'The CSV file is too large. The maximum size is 2 MB.';
$string['csvimportfiletype'] = 'Choose a file with a .csv extension.';
$string['csvimportinvalidheader'] = 'The CSV header could not be read.';
$string['csvimportmissingcolumns'] = 'The CSV file is missing required columns: {$a}.';
$string['csvimportmissingvalue'] = 'Row {$a} must include both a Question and an Answer.';
$string['csvimportnocards'] = 'The CSV file does not contain any card rows.';
$string['csvimportpreview'] = 'Preview CSV';
$string['csvimportpreviewcount'] = '{$a} cards are ready to import. Review them before continuing.';
$string['csvimportpreviewexpired'] = 'The CSV preview expired. Upload the file again.';
$string['csvimportrow'] = 'CSV row';
$string['csvimportsuccess'] = 'CSV import complete: {$a->created} created, {$a->reused} reused, {$a->skipped} duplicates skipped, and {$a->mediaimported} media files saved.';
$string['csvimporttitle'] = 'Import cards from CSV';
$string['csvimporttoomanyrows'] = 'A CSV file can contain no more than {$a} card rows.';
$string['csvimportunreadable'] = 'The CSV file could not be read.';
$string['csvimportuploaderror'] = 'The CSV file could not be uploaded. Please try again.';
$string['ceregoaudio'] = 'Media';
$string['ceregoaudiodownloadfailed'] = 'A Cerego media file could not be downloaded. The import was not changed; try uploading the export again.';
$string['ceregoaudiotypeinvalid'] = 'A Cerego file was not a supported audio or image type. The import was not changed.';
$string['ceregoincompleteexample'] = 'Cerego row {$a} has an example translation or recording but no example sentence.';
$string['ceregoinvalidmediaurl'] = 'Cerego row {$a} contains a media link that is not from an approved Cerego asset host.';
$string['ceregomediacount'] = '{$a} media files will be copied into Moodle when you confirm.';
$string['ceregoregionquestion'] = 'Identify the numbered regions in order.';
$string['ceregounsupporteditem'] = 'Cerego row {$a} uses an item type that this importer does not support.';
$string['defaultmasterygoal'] = 'Default mastery goal';
$string['duplicateset'] = 'Duplicate set';
$string['hint'] = 'Hint';
$string['masterygoal'] = 'Set Mastery goal';
$string['masterygoal_help'] = 'The mastery score students work toward in this activity. The card keeps its lifelong mastery score even when another course uses a different goal.';
$string['masterygoalerror'] = 'Enter a mastery goal from 0.1 to 5.9.';
$string['modulename'] = 'Adaptive Review';
$string['modulename_help'] = 'Adaptive Review helps students build long-term mastery through spaced review sessions. Students review learning items repeatedly, with material they know well appearing less frequently and difficult material returning more often.';
$string['modulenameplural'] = 'Adaptive Reviews';
$string['newcardaccess'] = 'Due reviews come first. Once they are complete, all new cards are available.';
$string['newcardaccessdue'] = 'Complete Due Today before starting new cards.';
$string['newcardsblockedbydue'] = 'Complete your due reviews before starting new cards.';
$string['pluginadministration'] = 'Adaptive Review administration';
$string['pluginname'] = 'Adaptive Review';

$string['question'] = 'Question';
$string['queue_all'] = 'All Cards';
$string['queue_due'] = 'Due Today';
$string['queue_new'] = 'New';
$string['queue_recent'] = 'Recently Learned';
$string['removefromset'] = 'Remove from set';
$string['repositoryempty'] = 'Create a learning set to begin building the repository.';
$string['repositorysets'] = 'Learning sets';
$string['repositorysharingnotice'] = 'Cards and sets in this repository are shared. Editing a card changes it in every set that uses it. Duplicate a set when you need an independent variation.';
$string['repositorytitle'] = 'Adaptive Review Repository';
$string['restore'] = 'Restore';
$string['restoreset'] = 'Restore set';
$string['reusecard'] = 'Reuse an existing card';
$string['searchcards'] = 'Search repository cards';
$string['searchsets'] = 'Search sets';
$string['setarchived'] = 'Learning set archived.';
$string['setcards'] = 'Cards in this set';
$string['setcopyname'] = '{$a} copy';
$string['setcreated'] = 'Learning set created.';
$string['setcreatenew'] = 'Create a new set for this activity';
$string['setdescription'] = 'Description';
$string['setduplicated'] = 'An independent copy of the set and its cards was created.';
$string['setname'] = 'Set name';
$string['setrestored'] = 'Learning set restored.';
$string['setselection'] = 'Learning set';
$string['setselection_help'] = 'Choose an existing repository set or create a new set for this activity. The mastery goal remains specific to this activity.';
$string['setselectionerror'] = 'Choose an active learning set.';
$string['settings'] = 'Adaptive Review Settings';






$string['setupdated'] = 'Learning set updated.';
$string['sharedcardwarning'] = 'This card is used in {$a} sets. Saving changes updates every set that uses it.';
$string['usedinsets'] = 'Used in sets';
$string['usedinsetscount'] = 'Used in {$a} sets';


// Progress bar
$string['progress_label'] = 'cards meeting the goal';
$string['progress_aria'] = 'Progress: {mastered} of {total} cards have reached the mastery goal';
$string['set_mastery'] = 'Set Mastery';
$string['progress_toward_goal'] = 'Progress Toward Goal';
$string['cards_at_goal'] = 'cards at goal';
$string['goal'] = 'Goal';



// Privacy metadata.
$string['privacy:metadata:adaptivereview_mastery'] = 'Information about user progress on Adaptive Review.';
$string['privacy:metadata:adaptivereview_mastery:userid'] = 'The user ID.';
$string['privacy:metadata:adaptivereview_mastery:cardid'] = 'The global card ID.';
$string['privacy:metadata:adaptivereview_mastery:box_number'] = 'The Leitner box the card is currently in.';
$string['privacy:metadata:adaptivereview_mastery:count_correct'] = 'The number of times the user answered the card correctly.';
$string['privacy:metadata:adaptivereview_mastery:count_wrong'] = 'The number of times the user answered the card incorrectly.';
$string['privacy:metadata:adaptivereview_mastery:last_reviewed'] = 'The timestamp when the card was last reviewed.';
$string['privacy:metadata:adaptivereview_mastery:masteryscore'] = 'The current mastery score for the card.';
$string['privacy:metadata:adaptivereview_mastery:requiredintervaldays'] = 'The scheduled review interval in days.';
$string['privacy:metadata:adaptivereview_mastery:nextreviewdate'] = 'The timestamp when the card is next scheduled for review.';
$string['privacy:metadata:adaptivereview_mastery:lastreviewdate'] = 'The timestamp of the last successful retrieval.';
$string['privacy:metadata:adaptivereview_sessions'] = 'Server-owned Adaptive Review session information.';
$string['privacy:metadata:adaptivereview_sessions:adaptivereviewid'] = 'The Adaptive Review activity ID.';
$string['privacy:metadata:adaptivereview_sessions:userid'] = 'The user who owns the session.';
$string['privacy:metadata:adaptivereview_sessions:sessionkey'] = 'The opaque identifier used for the review session.';
$string['privacy:metadata:adaptivereview_sessions:mode'] = 'The type of review or practice session.';
$string['privacy:metadata:adaptivereview_sessions:timecreated'] = 'The timestamp when the session started.';
$string['privacy:metadata:adaptivereview_sessions:timecompleted'] = 'The timestamp when the session completed.';
$string['privacy:metadata:adaptivereview_attempts'] = 'The history of retrieval judgments made during Adaptive Review sessions.';
$string['privacy:metadata:adaptivereview_attempts:sessionid'] = 'The review session containing the attempt.';
$string['privacy:metadata:adaptivereview_attempts:cardid'] = 'The global card presented for retrieval.';
$string['privacy:metadata:adaptivereview_attempts:attemptnumber'] = 'The attempt number for the card in its session.';
$string['privacy:metadata:adaptivereview_attempts:response'] = 'The learner response to the card.';
$string['privacy:metadata:adaptivereview_attempts:wasdue'] = 'Whether the card was due when the session started.';
$string['privacy:metadata:adaptivereview_attempts:isremediation'] = 'Whether this was a repeated attempt in the session.';
$string['privacy:metadata:adaptivereview_attempts:masteryeligible'] = 'Whether this attempt was eligible to affect mastery.';
$string['privacy:metadata:adaptivereview_attempts:masterybefore'] = 'The mastery score before the attempt.';
$string['privacy:metadata:adaptivereview_attempts:masterygain'] = 'The mastery gain applied for the attempt.';
$string['privacy:metadata:adaptivereview_attempts:masteryafter'] = 'The mastery score after the attempt.';
$string['privacy:metadata:adaptivereview_attempts:intervalbefore'] = 'The review interval before the attempt.';
$string['privacy:metadata:adaptivereview_attempts:intervalafter'] = 'The review interval after the attempt.';
$string['privacy:metadata:adaptivereview_attempts:previousreviewdate'] = 'The previous successful review timestamp.';
$string['privacy:metadata:adaptivereview_attempts:previousduedate'] = 'The due timestamp before the attempt.';
$string['privacy:metadata:adaptivereview_attempts:nextreviewdate'] = 'The due timestamp after the attempt.';
$string['privacy:metadata:adaptivereview_attempts:algorithmversion'] = 'The scheduling algorithm version used for the attempt.';
$string['privacy:metadata:adaptivereview_attempts:timecreated'] = 'The timestamp when the attempt was recorded.';
$string['privacy:metadata:adaptivereview_cards'] = 'Authorship information for global Adaptive Review cards.';
$string['privacy:metadata:adaptivereview_cards:createdby'] = 'The user who created the card.';
$string['privacy:metadata:adaptivereview_cards:modifiedby'] = 'The user who most recently modified the card.';
$string['privacy:metadata:adaptivereview_sets'] = 'Authorship information for global Adaptive Review sets.';
$string['privacy:metadata:adaptivereview_sets:createdby'] = 'The user who created the set.';
$string['privacy:metadata:adaptivereview_sets:modifiedby'] = 'The user who most recently modified the set.';
$string['lifelongmastery'] = 'Lifelong mastery';
$string['repositoryauthorship'] = 'Repository authorship';
$string['reviewhistory'] = 'Review history';
$string['reviewsessions'] = 'Review sessions';

// Management Interface
$string['demo_q1'] = 'Welcome to Adaptive Review.<br><br>What is the goal of this learning system?';
$string['demo_a1'] = 'The goal is to build durable, long-term memory through successful retrieval over increasing periods of time.';
$string['demo_h1'] = 'Think about how you remember things best long-term.';
$string['demo_q2'] = 'When should I choose <b>I Know It</b>?';
$string['demo_a2'] = 'Choose <b>I Know It</b> when you can retrieve the answer before seeing the back of the card. Successful spaced retrieval gradually increases lifelong card mastery.';
$string['demo_h2'] = 'Make your judgment before revealing the answer.';
$string['demo_q3'] = 'What happens when I choose <b>Not Yet</b>?';
$string['demo_a3'] = 'Your accumulated mastery is not reduced. The card returns for remediation and receives a shorter recovery review schedule.';
$string['demo_h3'] = 'Adaptive Review does not punish a missed retrieval.';
$string['demo_q4'] = 'Why do review intervals become longer?';
$string['demo_a4'] = 'Remembering a card after meaningful elapsed time provides stronger evidence of retention. Higher mastery therefore supports longer intervals, while every card eventually returns.';
$string['demo_h4'] = 'Mastery measures retention over time.';
$string['demo_q5'] = 'Usage note: Can these demo cards be deleted?';
$string['demo_a5'] = 'Yes. As soon as you import or create your own flashcards, the system will remove these demo cards automatically.';
$string['demo_h5'] = '';

$string['managecards'] = 'Manage Cards';
$string['backtoactivity'] = 'Back to activity';
$string['backtoactivitynamed'] = 'Back to {$a}';
$string['addsinglecard'] = 'Add single card';
$string['editsinglecard'] = 'Edit card';
$string['addcard'] = 'Save Card';
$string['updatecard'] = 'Save changes';
$string['cardadded'] = 'Card added successfully.';
$string['cardupdated'] = 'Card updated successfully.';
$string['cancel'] = 'Cancel';

$string['cardsdeleted'] = 'Successfully deleted {$a} cards.';
$string['deleteselected'] = 'Delete selected';
$string['confirmbulkdelete'] = 'Are you sure you want to delete the selected cards? This action cannot be undone.';
$string['error_limit_reached'] = 'Limit reached: For didactic reasons, a maximum of 200 cards per set is allowed.';
$string['error_limit_exceeded_import'] = 'Import failed: The limit of 200 cards would be exceeded. You can only add {$a} more cards to this set.';
$string['didactic_limit_notice'] = '<strong>Learning Tip:</strong> To ensure optimal learning success and avoid cognitive overload, each activity is limited to <strong>200 cards</strong>. For larger topics, we highly recommend splitting the material across multiple Adaptive Review activities (e.g., "Chapter 1", "Chapter 2") in your course.';
$string['bulkimport'] = 'Bulk Import (AI / Text)';
$string['bulkimportdesc'] = 'Paste a formatted text block to import multiple cards at once.';
$string['exportcards'] = 'Export cards (.txt)';
$string['prompt_instruction'] = 'Copy this prompt and use it with any AI to generate cards from your material:';
$string['prompt_type_selection'] = 'Select a learning method / question type:';
$string['prompt_type_standard'] = 'Standard (Q&A)';
$string['prompt_type_tf'] = 'True or False';
$string['prompt_type_vocab'] = 'Vocabulary / Terms';
$string['prompt_type_cloze'] = 'Fill-in-the-blank';
$string['prompt_type_jeopardy'] = 'Jeopardy (Answer-Question)';
$string['prompt_type_transfer'] = 'Transfer & Everyday Context';

$string['prompt_template_standard'] = 'Create flashcards from the following text for studying.
Format each card EXACTLY like this, with no markdown (no asterisks, no hashes), and separate all cards with ===CARD===.
Do not write an introduction, only the pure text code.

Example of the requested output format:
===CARD===
Q: What is the capital of France?
A: Paris
H: City of Love

===CARD===
Q: Who formulated the theory of relativity?
A: Albert Einstein

Here is the text you should create the cards from:';

$string['prompt_template_tf'] = 'Create True/False flashcards from the following text for studying.
Format each card EXACTLY like this, with no markdown, and separate all cards with ===CARD===.
Do not write an introduction, only the pure text code.

Example of the requested output format:
===CARD===
Q: True or False: Paris is the capital of Spain.
A: False. Paris is the capital of France.
H: Think of the Eiffel Tower.

===CARD===
Q: True or False: The Earth is flat.
A: False.

Here is the text you should create the cards from:';

$string['prompt_template_vocab'] = 'Extract the most important vocabulary or terms from the following text and create flashcards for studying.
Format each card EXACTLY like this, with no markdown, and separate all cards with ===CARD===.
Do not write an introduction, only the pure text code.

Example of the requested output format:
===CARD===
Q: The house (German)
A: Das Haus
H: Building for living

===CARD===
Q: Mitosis
A: Cell nucleus division

Here is the text you should create the cards from:';

$string['prompt_template_cloze'] = 'Create fill-in-the-blank flashcards from the following text for studying.
Format each card EXACTLY like this, with no markdown, and separate all cards with ===CARD===. The blank in the question is marked with [...], the required answer goes into the A field.
Do not write an introduction, only the pure text code.

Example of the requested output format:
===CARD===
Q: The capital of France is [...].
A: Paris
H: City of Love

===CARD===
Q: Albert Einstein formulated the [...].
A: Theory of Relativity

Here is the text you should create the cards from:';

$string['prompt_template_jeopardy'] = 'Create Jeopardy-style flashcards based on the following topic or text for studying.
The question (Q) describes an effect, term, or phenomenon, and the answer (A) must strictly be formulated as a counter-question (e.g., "What is...?").
Format each card EXACTLY like this, with no markdown, and separate all cards with ===CARD===.
Do not write an introduction, only the pure text code.

Example of the requested output format:
===CARD===
Q: Without this gas from the air, the plant could not build sugar.
A: What is Carbon Dioxide (CO2)?
H: It is a greenhouse gas.

===CARD===
Q: The plant produces this substance as an energy carrier for itself.
A: What is Glucose?

Here is the text you should create the cards from:';

$string['prompt_template_transfer'] = 'Create flashcards based on the following topic or text focusing on transfer of learning and everyday context.
The questions should encourage out-of-the-box thinking (why-questions, what-if scenarios).
Format each card EXACTLY like this, with no markdown, and separate all cards with ===CARD===.
Do not write an introduction, only the pure text code.

Example of the requested output format:
===CARD===
Q: Why do plants "breathe" oxygen at night even though they produce it during the day?
A: Because they cannot photosynthesize at night but consume energy through cellular respiration.

===CARD===
Q: What would happen if a plant were only exposed to green light?
A: It would die because it reflects green light and cannot use it to generate energy.
H: Think about why leaves look green.

Here is the text you should create the cards from:';
$string['import_placeholder'] = 'Paste cards here. Use one card per line, with question and answer separated by a tab or delimiter.';
$string['importcards'] = 'Import Cards';
$string['cardsimported'] = '{$a} cards were imported successfully.';
$string['existingcards'] = 'Existing cards';
$string['nocards'] = 'No cards found in this activity.';
$string['carddeleted'] = 'Card deleted.';
$string['confirmdeletecard'] = 'Are you sure you want to delete this card?';

// Vue Frontend App Strings
$string['dashboardtitle'] = 'Today\'s Review';
$string['dashboardsbtitle'] = 'Select a category';
$string['howitworks'] = 'How does Adaptive Review work?';
$string['cards'] = 'Cards';

$string['systemtitle'] = 'Build Long-Term Mastery';
$string['systemintro'] = 'Adaptive Review builds long-term retention through successful retrieval over increasing periods of time. Every card continues returning for review, even after reaching the activity goal.';

$string['known_btn'] = 'I Know It';
$string['quizmode'] = 'Quiz availability';
$string['quizmodeoptional'] = 'Available — student may turn quizzes off';
$string['quizmodedisabled'] = 'Disabled — use the card only';
$string['quizmodehelp'] = 'This applies when the card contains distractors or an imported spelling assessment.';
$string['optionalquizzes'] = 'Optional quizzes';
$string['optionalquizzesdesc'] = 'Use available multiple-choice or spelling checks. Turn this off to use cards only.';
$string['privacy:metadata:optionalquizzes'] = 'Whether the learner has chosen to use optional card quizzes.';
$string['known_desc'] = 'Successful retrieval increases mastery based on the time elapsed.';
$string['notyet_btn'] = 'Not Yet';
$string['notyet_desc'] = 'Your mastery is preserved and a shorter recovery review is scheduled.';

$string['again_btn'] = 'Review Again';
$string['again_desc'] = 'Keep the card at its current level for more practice.';

$string['hard_btn'] = 'Needs Work';
$string['hard_desc'] = 'The card moves back for additional review.';

$string['systemtip'] = '<strong>Tip:</strong> Focus on understanding difficult concepts before starting another review session.';
$string['gotit'] = 'Got it, let\'s go!';
$string['showhint'] = 'Show hint';
$string['taptoflip'] = 'Tap to flip';
$string['action_back'] = 'Back';
$string['action_stay'] = 'Stay';
$string['action_next'] = 'Next';
$string['backtodashboard'] = 'Back to dashboard';
$string['cardxofy_x'] = 'Card';
$string['cardxofy_y'] = 'of';
$string['loadingcards'] = 'Shuffling cards...';
$string['sessiondone'] = 'All done!';
$string['sessiondonedesc'] = 'Good job. Return to the dashboard to see your updated schedule.';
$string['feedback_grand_title'] = 'Masterpiece!';
$string['feedback_grand_desc'] = 'Excellent retrieval. Continue returning when reviews are due to strengthen long-term retention.';
$string['feedback_perfect_title'] = 'Strong Result';
$string['feedback_perfect_desc'] = 'You correctly Adaptive Reviewed all of the content. You have a solid grasp of this material.';
$string['feedback_good_title'] = 'Solid Performance';
$string['feedback_good_desc'] = 'You have a good overview. Consistent practice will close the remaining gaps.';
$string['feedback_okay_title'] = 'On the Right Track';
$string['feedback_okay_desc'] = 'The foundation is there. Another review session will reinforce your knowledge.';
$string['feedback_learn_title'] = 'Review Recommended';
$string['feedback_learn_desc'] = 'Some answers were difficult to Adaptive Review. Use the next round to train these specific topics.';
$string['completed'] = 'Completed';
$string['error_loading_cards'] = 'Could not load cards. Please check your connection.';
$string['error_saving_answer'] = 'Your answer could not be saved. Please try again.';
$string['reset_progress'] = 'Reset Learning Progress';
$string['reset_progress_confirm_title'] = 'Reset Learning Progress?';
$string['reset_progress_confirm_msg'] = 'Warning: This will reset all your learning progress. All cards will be moved back to "New". This cannot be undone!';
$string['reset_progress_btn'] = 'Yes, Reset';
$string['reset_progress_cancel'] = 'Cancel';
$string['reset_progress_done'] = 'Learning progress has been reset!';

$string['event_course_module_viewed'] = 'Adaptive Review activity viewed';

$string['bulkimporttitle'] = 'Bulk import';
$string['bulkimporttask'] = 'Adaptive Review bulk import';
$string['bulkbacktorepository'] = 'Back to the repository';
$string['bulkunitsheading'] = 'Build unit sets from existing lesson sets';
$string['bulkunitsintro'] = 'Upload a unit map CSV with the columns unit_name and set_name. For each unit, a new set is created that holds the cards of its lesson sets in order. Lesson sets must already exist. Units that already have cards are left alone.';
$string['bulkzipheading'] = 'Import a zip of Cerego CSV exports';
$string['bulkzipintro'] = 'Upload a zip of Cerego CSV files. Include _manifest.csv for set names, and _unit_map.csv to build unit sets too. You see a preview first. The import then runs in the background, so cron has to be running.';
$string['bulkunitmapfile'] = 'Unit map CSV';
$string['bulkzipfile'] = 'Zip file';
$string['bulkgoal'] = 'Default mastery goal for new sets';
$string['bulkunitsonly'] = 'Build unit sets only';
$string['bulkunitsonly_help'] = 'Skip the lesson sets and build only the unit sets from the zip. Use this when the lesson sets were imported before.';
$string['bulkpreview'] = 'Preview';
$string['bulkpreviewheading'] = 'Preview';
$string['bulkcolname'] = 'Set';
$string['bulkcollessons'] = 'Lessons';
$string['bulkcolcards'] = 'Cards';
$string['bulkexists'] = 'Already exists';
$string['bulknew'] = 'New';
$string['bulkunit'] = 'Unit set';
$string['bulkconfirmunits'] = 'Build these unit sets';
$string['bulkconfirmzip'] = 'Start the import';
$string['bulkstartover'] = 'Start over';
$string['bulkunitsdone'] = 'Done. Unit sets created: {$a->setscreated}. Skipped: {$a->setsskipped}. Cards added: {$a->cardsadded}.';
$string['bulkqueued'] = 'The import is queued. It starts the next time cron runs. Reload this page to see progress.';
$string['bulkjobsheading'] = 'Recent imports';
$string['bulknojobs'] = 'No imports yet.';
$string['bulkzipmissing'] = 'The uploaded zip file is missing.';
$string['bulkplanerrors'] = 'The import was not run: {$a}';
$string['bulkimportlink'] = 'Bulk import';
