import React from "react";
import { injectable } from "inversify";
import { type FormItemProps } from "antd";
import { Trans } from "@pimcore/studio-ui-bundle/app";
import {
    DynamicTypeObjectDataInput,
    type InputObjectDataDefinition,
    type InputProps,
} from "@pimcore/studio-ui-bundle/modules/element";
import { CronInput } from "./CronInput";

// OCPS 1.0 five-field cron; keep in step with Cron.php
const FIELD_VALUES = [
    String.raw`[0-5]?\d`,
    String.raw`[01]?\d|2[0-3]`,
    String.raw`0?[1-9]|[12]\d|3[01]`,
    String.raw`0?[1-9]|1[0-2]|JAN|FEB|MAR|APR|MAY|JUN|JUL|AUG|SEP|OCT|NOV|DEC`,
    String.raw`0?[0-7]|SUN|MON|TUE|WED|THU|FRI|SAT`,
];

const fieldPattern = (value: string): string => {
    const item = String.raw`(?:(?:\*|(?:${value})-(?:${value}))(?:/[1-9]\d*)?|(?:${value}))`;

    return `${item}(?:,${item})*`;
};

const CRON_PATTERN = new RegExp(
    String.raw`^[ \t]*${FIELD_VALUES.map(fieldPattern).join(String.raw`[ \t]+`)}[ \t]*$`,
    "i",
);

@injectable()
export class CronObjectData extends DynamicTypeObjectDataInput {
    id: string = "cron";

    getObjectDataComponent(props: InputProps): React.ReactElement<InputProps> {
        return <CronInput { ...props } />;
    }

    getObjectDataFormItemProps(props: InputObjectDataDefinition): FormItemProps {
        const inherited = super.getObjectDataFormItemProps(props);

        return {
            ...inherited,
            rules: [...(inherited.rules ?? []), { pattern: CRON_PATTERN, message: <Trans i18nKey="cron.invalid" /> }],
        };
    }
}
