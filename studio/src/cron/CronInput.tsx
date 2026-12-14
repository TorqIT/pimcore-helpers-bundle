import React from "react";
import { Input } from "@pimcore/studio-ui-bundle/components";
import { type InputProps } from "@pimcore/studio-ui-bundle/modules/element";
import { toCssDimension } from "@pimcore/studio-ui-bundle/utils";

export type CronInputProps = InputProps & {
    onChange?: React.ChangeEventHandler<HTMLInputElement>;
};

export const CronInput = (props: CronInputProps): React.JSX.Element => {
    return (
      <Input
        autoComplete="off"
        className={ props.className }
        disabled={ props.disabled === true }
        inherited={ props.inherited }
        noteditable={ props.noteditable === true }
        onChange={ props.onChange }
        style={ { maxWidth: toCssDimension(props.width, props.defaultFieldWidth.large) } }
        value={ props.value }
      />
    );
};
