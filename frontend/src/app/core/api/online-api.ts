import { Injectable, inject } from '@angular/core';

import { Api } from '../../api/generated/api';
import { getApiOnlineCount, getApiOnlineList } from '../../api/generated/functions';
import { OnlineCountResponse, OnlineListResponse } from '../../api/generated/models';

@Injectable({ providedIn: 'root' })
export class OnlineApi {
    private readonly api = inject(Api);

    list(): Promise<OnlineListResponse> {
        return this.api.invoke(getApiOnlineList, {});
    }

    count(): Promise<OnlineCountResponse> {
        return this.api.invoke(getApiOnlineCount, {});
    }
}
