import { JOBS } from './jobs.js';

self.onmessage = ({ data: { id, kind, input } }) => {
    try { self.postMessage({ id, result: JOBS[kind](input) }); } catch (error) { self.postMessage({ id, error: String(error?.message ?? error) }); }
};
