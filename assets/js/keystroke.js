function editDistance(source, target) {
    const sourceLength = source.length;
    const targetLength = target.length;

    const ACTIONS = {
        DELETE: 'delete',
        SUBSTITUTE: 'substitute',
        INSERT: 'insert',
        MATCH: 'match'
    };

    const createMatrix = (rows, cols) =>
        Array.from({length: rows}, () => Array(cols).fill(null));

    const matrix = createMatrix(sourceLength + 1, targetLength + 1);

    function getNextPosition(fromS, fromT, action){
        switch (action){
            case ACTIONS.MATCH: return {s: fromS + 1, t: fromT + 1};
            case ACTIONS.SUBSTITUTE: return {s: fromS + 1, t: fromT + 1};
            case ACTIONS.DELETE: return {s: fromS + 1, t: fromT};
            case ACTIONS.INSERT: return {s: fromS, t: fromT + 1};
        }
    }

    function bestChoice(s, t){
        const options = matrix[s][t];
        const [bestAction, bestValue] = Object.entries(options).reduce(
            ([bestKey, bestValue], [key, value]) => {
                if(value.score > bestValue.score) return [key, value];
                if(value.score < bestValue.score) return [bestKey, bestValue];
                if(key === ACTIONS.DELETE){ // prefer deletion
                    return [key, value]
                }
                return [bestKey, bestValue];
            }
        );
        return [bestValue.score, bestAction];
    }

    function bestFromNext(fromS, fromT, action){
        const nextPosition = getNextPosition(fromS, fromT, action);
        return bestChoice(nextPosition.s, nextPosition.t);
    }

    function bestIfMatch(fromS, fromT) {
        const next = getNextPosition(fromS, fromT, ACTIONS.MATCH);
        const [scoreFromNext, actionFromNext] = bestFromNext(fromS, fromT, ACTIONS.MATCH);

        if(actionFromNext !== ACTIONS.MATCH && (matrix[next.s][next.t][ACTIONS.MATCH])){
            const singleMatchScore = 1 + scoreFromNext;
            const doubleMatchScore = 2 + matrix[next.s][next.t][ACTIONS.MATCH].score;
            if(doubleMatchScore > singleMatchScore){
                return [doubleMatchScore, ACTIONS.MATCH];
            }
        }

        const scoreGain = actionFromNext === ACTIONS.MATCH ? 2 : 1;
        return [scoreGain + scoreFromNext, actionFromNext];
    }

    for (let t = targetLength; t >= 0; t--) {
        for (let s = sourceLength; s >= 0; s--) {
            const options = {};

            if (s >= sourceLength) {
                options[ACTIONS.INSERT] = {score: 0, nextAction: ACTIONS.INSERT};
            } else if (t >= targetLength) {
                options[ACTIONS.DELETE] = {score: 0, nextAction: ACTIONS.DELETE};
            } else {
                const [scoreIfInsert, nextActionIfInsert] = bestFromNext(s, t, ACTIONS.INSERT);
                options[ACTIONS.INSERT] = {score: scoreIfInsert, nextAction: nextActionIfInsert};

                const [scoreIfDelete, nextActionIfDelete] = bestFromNext(s, t, ACTIONS.DELETE);
                options[ACTIONS.DELETE] = {score: scoreIfDelete, nextAction: nextActionIfDelete};

                const canMatch = source[s].key === target[t];
                if(canMatch) {
                    const [scoreIfMatch, nextActionIfMatch] = bestIfMatch(s, t);
                    options[ACTIONS.MATCH] = {score: scoreIfMatch, nextAction: nextActionIfMatch};
                } else {
                    const [scoreIfSubstitute, nextActionIfSubstitute] = bestFromNext(s, t, ACTIONS.SUBSTITUTE);
                    options[ACTIONS.SUBSTITUTE] = {score: scoreIfSubstitute, nextAction: nextActionIfSubstitute};
                }

            }
            matrix[s][t] = options;
        }
    }


    const result = Array.from(target).map(() => ({
        timeToNextPress: null,
        holdTime: null
    }));



    let index = {s: 0, t: 0};

    while (index.t < targetLength) {
        const [_, action] = bestChoice(index.s, index.t);

        if (action === ACTIONS.MATCH) {
            result[index.t].timeToNextPress = source[index.s].timeToNextPress;
            result[index.t].holdTime = source[index.s].holdTime;
        } else if (index.t > 0) {
            result[index.t - 1].timeToNextPress = null;
            result[index.t].holdTime = null;
            result[index.t].timeToNextPress = null;
        }
        index = getNextPosition(index.s, index.t, action);
    }

    const [totalScore, _] = bestChoice(0, 0);
    return [2 * targetLength - 1 - totalScore, result];
}


function isPrintableKey(key) {
    return key.length === 1;
}



document.addEventListener("DOMContentLoaded", function () {
    // Elements
    const inputField = document.getElementById("keystroke-input");
    const clearButton = document.getElementById("clear-button");
    const form = document.getElementById("form");

    // Variables
    let keys = [];
    let keyEvents = [];

    function reset() {
        inputField.value = "";
        keys = [];
        keyEvents = [];
        inputField.focus();
    }

    reset();

    function keyEventsToVectors() {
        let previousPressTime = null;
        let passed = {};
        for(const event of keyEvents){
            if(event.type === "down" && isPrintableKey(event.key)){
                if(previousPressTime){
                    keys[keys.length - 1].timeToNextPress = event.time - previousPressTime;
                }
                keys.push({
                    key: event.key,
                    timeToNextPress: null,
                    holdTime: null
                });
                const longHold = passed[event.code];
                if(longHold){
                    delete passed[event.code];
                    keys[longHold.index].holdTime = event.time - longHold.time;
                }
                passed[event.code] = {
                    time: event.time,
                    index: keys.length - 1
                }
                previousPressTime = event.time;

            } else { // up
                const downKey = passed[event.code];
                delete passed[event.code];
                if(downKey){
                    keys[downKey.index].holdTime = event.time - downKey.time;
                }
            }
        }
    }

    inputField.addEventListener("keydown", function (e) {
        const now = performance.now();
        keyEvents.push({
            type: "down",
            code: e.code,
            key: e.key,
            time: now,
        });

    });

    inputField.addEventListener("keyup", function (e) {
        const now = performance.now();
        keyEvents.push({
            type: "up",
            code: e.code,
            key: e.key,
            time: now,
        });
    });

    form.addEventListener("submit", function (e) {
        e.preventDefault();

        const target = variablesKeystroke.phrase;
        keyEventsToVectors();
        console.log(keys);
        const [missing, result] = editDistance(keys, target);
        alert(missing);




        send_keystroke_data(result);
        reset();
    });


    clearButton.addEventListener("click", reset);


});
