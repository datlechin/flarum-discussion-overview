import type User from 'flarum/common/models/User';

declare module 'flarum/common/models/Discussion' {
  export default interface Discussion {
    visibleParticipantCount: () => number;
    participants: () => false | (User | undefined)[];
  }
}
