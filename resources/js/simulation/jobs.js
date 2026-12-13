import { ashArrival, simulateAsh, simulateLahar, simulateTsunami } from './physics.js';

export const JOBS = {
    abu: ({ cities, ...input }) => { const result = simulateAsh(input); return { ...result, arrivals: cities.map(city => ({ city, ...ashArrival(result, city) })).filter(a => a.fallen !== null).sort((a, b) => a.fallen - b.fallen) }; },
    lahar: ({ grid, summit }) => simulateLahar(grid, summit),
    tsunami: ({ grid, epicentre, magnitude, maxMinutes }) => simulateTsunami(grid, epicentre, magnitude, maxMinutes),
};
