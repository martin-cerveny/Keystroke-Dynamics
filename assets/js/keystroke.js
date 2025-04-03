/**
 * Splits a string into normalized grapheme clusters (visual characters),
 * using the given locale for language-specific segmentation.
 *
 * @param {string} str - The input string to segment
 * @param {string} locale - BCP 47 locale identifier (e.g. "en-US")
 * @returns {string[]} Array of normalized grapheme clusters
 */
function toNormalizedGraphemes(str, locale= undefined) {
    const segmenter = new Intl.Segmenter(locale, { granularity: 'grapheme' });
    return Array.from(segmenter.segment(str), s => s.segment.normalize());
}

/**
 * Returns the ideal "perfect match" score for a phrase,
 * assuming no typos were made during typing.
 *
 * The formula gives:
 *   - 1 point for each character's hold time (max: phrase.length)
 *   - 1 point for each time-to-next-press (max: phrase.length - 1, since the last character has no next key)
 *
 * @param {number} phraseLength - The length of the phrase
 * @returns {number} The score representing a perfect (no-typo) input
 */
function noTypoScore(phraseLength) {
    if (phraseLength === 0) {
        return 0;
    }
    return phraseLength * 2 - 1;
}

/**
 * Computes the optimal alignment between a user's typed input and the intended target phrase.
 *
 * This algorithm is inspired by Levenshtein distance, but instead of minimizing edits,
 * the goal is to maximize a custom score based on character matches and their timing structure.
 *
 * Objective
 * To find the highest-scoring alignment of the input to the original phrase,
 * accounting for possible typos and missing characters, while preserving the correct character order.
 *
 * Allowed Operations
 * 1. Match a character from the input to a matching character in the target phrase.
 * 2. Ignore (i.e., delete) a character from the input — representing an extra/incorrect key press.
 * 3. Insert a missing character into the input — modeling a typo (i.e., character from the phrase that was not typed).
 *
 * Scoring
 * Once an alignment is constructed, the score is computed as:
 * - +1 point for each matched character (representing the key's hold time).
 * - +1 point for each consecutive pair of matched characters that also appear consecutively in both input and target
 *      (representing the time between key presses — "time to next press").
 *
 * @param source
 * @param originalPhrase
 * @param locale
 * @returns {(number|{timeToNextPress: null, holdTime: null}[])[]}
 */
function editDistance(source, originalPhrase, locale = undefined) {
    const target = toNormalizedGraphemes(originalPhrase);
    const sourceLength = source.length;
    const targetLength = target.length;
    const ACTIONS = {
        DELETE: 'delete',
        INSERT: 'insert',
        MATCH: 'match'
    };

    const createMatrix = (rows, cols) => Array.from({length: rows}, () => Array(cols).fill(null));

    // memoization[s][t] contains the best strategy for aligning source.substring(s) with target.substring(t).
    // For action in ACTIONS (DELETE, INSERT, MATCH -- if possible to match), it stores:
    //   - bestScore: the highest score achievable when starting with this action
    //   - nextAction: the action that should follow to maintain that optimal score
    const memoization = createMatrix(sourceLength + 1, targetLength + 1);

    function getPositionAfterAction(fromS, fromT, action) {
        switch (action) {
            case ACTIONS.MATCH:
                // both characters match, so we move forward in both source and target.
                return {s: fromS + 1, t: fromT + 1};
            case ACTIONS.DELETE:
                // skip a character in the source, but stay at the same position in target.
                return {s: fromS + 1, t: fromT};
            case ACTIONS.INSERT:
                // skip a character in the target, but stay at the same position in source.
                return {s: fromS, t: fromT + 1};
        }
    }

    // Returns the optimal first action and the highest alignment score
    // for the best strategy to align source.substring(s) with target.substring(t).
    function getBestScoreAndActionAtPosition(s, t) {
        const options = memoization[s][t];
        const [bestAction, bestValue] = Object.entries(options).reduce(([bestKey, bestValue], [key, value]) => {
            if (value.bestScore > bestValue.bestScore) return [key, value];
            if (value.bestScore < bestValue.bestScore) return [bestKey, bestValue];
            // If multiple actions result in the same best score, prefer DELETION.
            // This ensures that the latest version of the user's input is matched —
            // for example, if the user retyped a word, the most recent one will be aligned.
            if (key === ACTIONS.DELETE) {
                return [key, value]
            }
            return [bestKey, bestValue];
        });
        return [bestValue.bestScore, bestAction];
    }

    // Applies the given action to source.substring(fromS) and target.substring(fromT),
    // then returns the best first action and highest alignment score for the resulting substrings of source and target.
    function getBestScoreAndActionAfterAction(fromS, fromT, action) {
        const nextPosition = getPositionAfterAction(fromS, fromT, action);
        return getBestScoreAndActionAtPosition(nextPosition.s, nextPosition.t);
    }

    // Returns the best alignment score and next action assuming a MATCH at the current position.
    function getBestScoreAndNextActionAfterMatch(fromS, fromT) {
        const next = getPositionAfterAction(fromS, fromT, ACTIONS.MATCH);
        const [scoreFromNext, actionFromNext] = getBestScoreAndActionAfterAction(fromS, fromT, ACTIONS.MATCH);

        // If a double MATCH is possible but not necessary to achieve the maximum score from the remaining source and target
        if (actionFromNext !== ACTIONS.MATCH && (memoization[next.s][next.t][ACTIONS.MATCH])) {
            const singleMatchScore = 1 + scoreFromNext;
            const doubleMatchScore = 2 + memoization[next.s][next.t][ACTIONS.MATCH].bestScore;
            if (doubleMatchScore > singleMatchScore) {
                return [doubleMatchScore, ACTIONS.MATCH];
            }
        }

        const scoreGain = actionFromNext === ACTIONS.MATCH ? 2 : 1;
        return [scoreGain + scoreFromNext, actionFromNext];
    }

    // start filling the memoization table from the end
    for (let t = targetLength; t >= 0; t--) {
        for (let s = sourceLength; s >= 0; s--) {
            const options = {};
            if (s >= sourceLength) {
                options[ACTIONS.INSERT] = {bestScore: 0, nextAction: ACTIONS.INSERT};
            } else if (t >= targetLength) {
                options[ACTIONS.DELETE] = {bestScore: 0, nextAction: ACTIONS.DELETE};
            } else {
                const [scoreIfInsert, nextActionIfInsert] = getBestScoreAndActionAfterAction(s, t, ACTIONS.INSERT);
                options[ACTIONS.INSERT] = {bestScore: scoreIfInsert, nextAction: nextActionIfInsert};

                const [scoreIfDelete, nextActionIfDelete] = getBestScoreAndActionAfterAction(s, t, ACTIONS.DELETE);
                options[ACTIONS.DELETE] = {bestScore: scoreIfDelete, nextAction: nextActionIfDelete};

                const canMatch = source[s].key === target[t];
                if (canMatch) {
                    const [scoreIfMatch, nextActionIfMatch] = getBestScoreAndNextActionAfterMatch(s, t);
                    options[ACTIONS.MATCH] = {bestScore: scoreIfMatch, nextAction: nextActionIfMatch};
                }
            }
            memoization[s][t] = options;
        }
    }

    // Reconstruct the mapping with best score.
    // This walks through the memoized best path to align the source with the target,
    // filling in the result array with timing info from the source (if matched).

    const result = Array.from(target).map(() => ({
        timeToNextPress: null, holdTime: null
    }));

    let index = {s: 0, t: 0};

    let [totalScore, currentAction] = getBestScoreAndActionAtPosition(index.s, index.t);

    while (index.t < targetLength) {
        if (currentAction === ACTIONS.MATCH) {
            // If current characters are matched, transfer timing data from source to result
            result[index.t].timeToNextPress = source[index.s].timeToNextPress;
            result[index.t].holdTime = source[index.s].holdTime;
        } else if (index.t > 0) {
            // If it's not a MATCH (i.e., INSERT or DELETE), clear potentially invalid timing data
            result[index.t - 1].timeToNextPress = null;
        }

        const newAction = memoization[index.s][index.t][currentAction].nextAction;
        index = getPositionAfterAction(index.s, index.t, currentAction);
        currentAction = newAction;
    }
    console.log(noTypoScore(target.length) - totalScore);
    return [noTypoScore(target.length) - totalScore, result];
}

/**
 * Converts a sequence of raw keyboard events into an array of objects,
 * each representing a produced printable character and its associated timing data.
 *
 * Each object corresponds to a group of key events (one or more)
 * that resulted in a single printable character (e.g. "é" from a composed sequence).
 *
 * For each character:
 * - `key`: the resulting printable character (e.g. "a", "é")
 * - `holdTime`: the sum of all individual key hold durations involved in producing the character
 * - `timeToNextPress`: the time interval from this character's first key press-down
 *                      to the next character's first key press-down (null for the last one)
 *
 * The "press-down time" of the character is defined as the downTime of the first key in the group.
 * If no matching "keyup" is found for a "keydown" event, the fallback is `submitTime`.
 *
 * @param {Array} keyEvents - List of keyboard event objects (type, key, code, time, etc.)
 * @param {number} submitTime - Fallback timestamp if a keyup event is missing
 * @returns {Array} Array of objects with shape: { key, holdTime, timeToNextPress }
 */
function extractKeystrokeFeatures(keyEvents, submitTime) {

    const pairedKeyEvents = [];
    const result = [];

    // Step 1: Match keydown events with corresponding keyup events based on `code`
    for (let i = 0; i < keyEvents.length; i++) {
        const event = keyEvents[i];
        if (event.type === "down") {
            const keyStroke = {
                key: event.key,
                isPrintable: event.isPrintable,
                downTime: event.time,
                upTime: submitTime, // Will be updated if a matching keyup event is found later
            };
            // Search for the corresponding keyup event
            for (let j = i + 1; j < keyEvents.length; j++) {
                const nextEvent = keyEvents[j];
                if (nextEvent.code === event.code) {
                    keyStroke.upTime = nextEvent.time;
                    break;
                }
            }
            pairedKeyEvents.push(keyStroke);
        }
    }
    // Step 2: Group key events that form a single printable character,
    // calculate hold times and intervals between key presses
    let previousDownTime = null;
    for (let i = 0; i < pairedKeyEvents.length;) {
        const key = pairedKeyEvents[i];
        const downTime = key.downTime;
        let holdTime = 0;

        // Go through the whole group of keys that produce one printable character,
        // and sum up their hold times
        let j = i;
        while (j < pairedKeyEvents.length) {
            const currentHold = pairedKeyEvents[j].upTime - pairedKeyEvents[j].downTime;
            holdTime += currentHold;
            if (pairedKeyEvents[j].isPrintable) {
                break;
            }
            j++;
        }

        if (j < pairedKeyEvents.length) {
            if (result.length > 0) {
                result[result.length - 1].timeToNextPress = downTime - previousDownTime;
            }
            result.push({
                key: pairedKeyEvents[j].key, timeToNextPress: null, holdTime: holdTime
            });
            previousDownTime = downTime;
        }
        i = j + 1;
    }
    return result;
}

/**
 * Attaches event listeners to an input field to capture detailed keystroke data.
 * Events are stored into the provided `state.keyEvents` array.
 *
 * Captured events track both timing and character-level information:
 *
 * For each "keydown" event, the following data is collected:
 * - `type`: "down" — marks that the key was pressed down
 * - `code`: physical key identifier (e.g. "KeyA", "Digit2")
 * - `key`: actual character produced (e.g. "a", "é"), set to null if no character was produced, filled in later via `beforeinput`
 * - `isPrintable`: true if the key press results in visible text; for composed characters, only true for the final key in the composition sequence.
 * - `time`: timestamp when the key was pressed (from `e.timeStamp`)
 *
 * For each "keyup" event:
 * - `type`: "up" — marks that the key was released
 * - `code`: matches the keydown's `code`
 * - `time`: timestamp of the key release
 *
 * These events are later processed into higher-level keystroke features.
 *
 * @param {HTMLElement} inputField - The input element to observe
 * @param {Object} state - Object with a `keyEvents` array to store captured data
 */
function registerKeystrokeCapture(inputField, state) {

    inputField.addEventListener("keydown", function (e) {
        state.keyEvents.push({
            type: "down",
            code: e.code,
            key: null,  // Will be updated via `beforeinput` if the key press produces visible output
            isPrintable: false, // Will be updated via `beforeinput` if the key press produces visible output
            time: e.timeStamp,
        });
    });

    inputField.addEventListener("keyup", function (e) {
        state.keyEvents.push({
            type: "up",
            code: e.code,
            time: e.timeStamp,
        });
    });

    inputField.addEventListener("beforeinput", function (e) {
        if (state.keyEvents.length > 0) {
            state.keyEvents[state.keyEvents.length - 1].key = e.data ? e.data.normalize() : null; // Normalize to standard Unicode form
            // We're in the `beforeinput` event, which means input is about to change.
            // If the character is not part of a composition (e.g. a plain "a"), it's considered printable.
            // Otherwise, we can't yet determine if the composition has finished — this will be updated in the `compositionend` event.
            state.keyEvents[state.keyEvents.length - 1].isPrintable = !e.isComposing;
            console.log(e.data);
        }
    });

    inputField.addEventListener("compositionend", function (e) {
        if (state.keyEvents.length > 0) {
            // Also handles cases where the composition is canceled (e.g. by pressing Esc or Backspace).
            // In such cases, the resulting character may be null or an empty string,
            // but `isPrintable` will still be set to true — allowing us to treat it as a typo.
            state.keyEvents[state.keyEvents.length - 1].isPrintable = true;
        }

    })

}