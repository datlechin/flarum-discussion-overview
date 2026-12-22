import Extend from 'flarum/common/extenders';
import Discussion from 'flarum/common/models/Discussion';
import type User from 'flarum/common/models/User';

export default [new Extend.Model(Discussion).attribute<number>('visibleParticipantCount').hasMany<User>('participants')];
