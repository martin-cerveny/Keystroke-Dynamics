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

    let [totalScore, currentAction] = bestChoice(index.s, index.t);

    while (index.t < targetLength) {
        if (currentAction === ACTIONS.MATCH) {
            result[index.t].timeToNextPress = source[index.s].timeToNextPress;
            result[index.t].holdTime = source[index.s].holdTime;
        } else if (index.t > 0) {
            result[index.t - 1].timeToNextPress = null;
            result[index.t].holdTime = null;
            result[index.t].timeToNextPress = null;
        }


        const newAction = matrix[index.s][index.t][currentAction].nextAction;
        index = getNextPosition(index.s, index.t, currentAction);
        currentAction = newAction;
    }
    return [noTypoScore(target) - totalScore, result];
}


function isPrintableKey(key) {
    return key && key.length === 1;
}

function noTypoScore(phrase){
    const length = phrase.length;
    if(length === 0){
        return 0;
    }
    return length * 2 - 1;
}

function keyEventsToVectors(keyEvents, submitTime) {

    const keys = [];
    const allKeys = [];

    for (let i = 0; i < keyEvents.length; i++) {
        const event = keyEvents[i];
        if(event.type === "down"){
            allKeys.push({
                key: event.key,
                isPrintable: event.isPrintable,
                downTime: event.time,
                upTime: submitTime,
                isComposing: event.isComposing
            });
            for(let j = i + 1; j < keyEvents.length; j++){
                const nextEvent = keyEvents[j];
                if(nextEvent.code === event.code){
                    allKeys[allKeys.length-1].upTime = nextEvent.time;
                    break;
                }
            }
        }
    }
    let previousDownTime = null;
    for(let i = 0; i < allKeys.length;){
        const key = allKeys[i];
        const downTime = key.downTime;
        let holdTime = 0;

        let j = i;
        while(j < allKeys.length){
            const currentHold = allKeys[j].upTime - allKeys[j].downTime;
            holdTime += currentHold;
            if(allKeys[j].isPrintable){
                break;
            }
            j++;
        }

        if(j < allKeys.length && allKeys[j].isPrintable){
            if(keys.length > 0){
                keys[keys.length - 1].timeToNextPress = downTime - previousDownTime;
            }
            keys.push(
                {
                    key: allKeys[j].key,
                    timeToNextPress: null,
                    holdTime: holdTime
                }
            );
            previousDownTime = downTime;
        }
        i = j+1;
    }
    return keys;
}
