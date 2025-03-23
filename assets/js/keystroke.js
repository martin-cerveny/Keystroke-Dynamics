function editDistance(source, target) {
    const sourceLength = source.length;
    const targetLength = target.length;

    const ACTIONS = {
        DELETION: 'deletion',
        SUBSTITUTION: 'substitution',
        INSERTION: 'insertion'
    };

    const createMatrix = (rows, cols) =>
        Array.from({length: rows}, () => Array(cols).fill(null));

    const getNextPositions = (s, t) => ({
        [ACTIONS.SUBSTITUTION]: {s: s + 1, t: t + 1},
        [ACTIONS.DELETION]: {s: s + 1, t},
        [ACTIONS.INSERTION]: {s, t: t + 1}
    });

    const matrix = createMatrix(sourceLength + 1, targetLength + 1);

    for (let t = targetLength; t >= 0; t--) {
        for (let s = sourceLength; s >= 0; s--) {

            const next = getNextPositions(s, t);
            let best;
            let isMatch = false;

            if (s >= sourceLength) {
                best = {action: ACTIONS.INSERTION, distance: targetLength - t};
            } else if (t >= targetLength) {
                best = {action: ACTIONS.DELETION, distance: sourceLength - s};
            } else {
                isMatch = source[s].key === target[t];

                const options = [
                    {
                        action: ACTIONS.SUBSTITUTION,
                        distance: matrix[next[ACTIONS.SUBSTITUTION].s][next[ACTIONS.SUBSTITUTION].t].distance + (isMatch ? 0 : 1),
                        match: isMatch
                    },
                    {
                        action: ACTIONS.DELETION,
                        distance: 1 + matrix[next[ACTIONS.DELETION].s][next[ACTIONS.DELETION].t].distance,
                        match: false
                    },
                    {
                        action: ACTIONS.INSERTION,
                        distance: 1 + matrix[next[ACTIONS.INSERTION].s][next[ACTIONS.INSERTION].t].distance,
                        match: false
                    }
                ];


                best = options.reduce((a, b) => {
                    if (b.distance < a.distance) return b;
                    if (b.distance > a.distance) return a;

                    if (a.action === ACTIONS.DELETION) return a;
                    return b;
                });
                console.log(best.action);
                console.log(best.distance);
                console.log(1 + matrix[next[ACTIONS.DELETION].s][next[ACTIONS.DELETION].t].distance);
            }

            matrix[s][t] = {
                distance: best.distance,
                next: next[best.action],
                match: best.match ?? false
            };
        }
    }
    const result = Array.from(target).map(() => ({
        timeToNextPress: null,
        holdTime: null
    }));



    let index = {s: 0, t: 0};

    while (index.t < targetLength) {
        const {match, next} = matrix[index.s][index.t];
        if (match) {
            result[index.t].timeToNextPress = source[index.s].timeToNextPress;
            result[index.t].holdTime = source[index.s].holdTime;
        } else if (index.t > 0) {
            result[index.t - 1].timeToNextPress = null;
            result[index.t].holdTime = null;
            result[index.t].timeToNextPress = null;
        }
        index = next;
    }

    return [matrix[0][0].distance, result];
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
        const [distance, result] = editDistance(keys, target);




        send_keystroke_data(result);
        reset();
    });


    clearButton.addEventListener("click", reset);


});
